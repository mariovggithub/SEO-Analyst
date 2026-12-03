import { router, usePage } from '@inertiajs/vue3';
import { onMounted, onUnmounted, readonly, shallowRef } from 'vue';
import { login, logout } from '@/routes';
import { heartbeat } from '@/routes/session';

const ACTIVITY_STORAGE_KEY = 'seo_analyst_last_activity_ms';
const LOGOUT_SYNC_KEY = 'seo_analyst_forced_logout_at';
const HEARTBEAT_INTERVAL_MS = 60_000;
const ACTIVITY_THROTTLE_MS = 1_000;

function readXsrfToken(): string {
    if (typeof document === 'undefined') {
        return '';
    }

    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export function useIdleLogout() {
    const page = usePage();
    const showWarning = shallowRef(false);
    const remainingSeconds = shallowRef(60);
    const isExtending = shallowRef(false);

    let lastActivityMs = Date.now();
    let lastEventRecordedMs = 0;
    let lastHeartbeatSentMs = 0;
    let checkIntervalId: number | null = null;
    let isLoggingOut = false;

    const getTimeoutConfig = () => {
        const config = page.props.sessionTimeout;
        const timeoutSeconds = config?.timeoutSeconds ?? 900;
        const warningSeconds = Math.min(
            config?.warningSeconds ?? 60,
            Math.max(10, timeoutSeconds - 10),
        );
        return { timeoutSeconds, warningSeconds };
    };

    const syncTimestampToStorage = (timestampMs: number) => {
        try {
            localStorage.setItem(ACTIVITY_STORAGE_KEY, String(timestampMs));
        } catch {
            // Ignore storage quota or private-mode restrictions.
        }
    };

    const sendHeartbeat = async () => {
        const now = Date.now();
        lastHeartbeatSentMs = now;

        try {
            const response = await fetch(heartbeat.url(), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': readXsrfToken(),
                },
            });

            if (response.status === 401 || response.status === 419) {
                void performAutoLogout(true);
            }
        } catch {
            // Network errors are handled naturally on the next user request.
        }
    };

    const recordActivity = (forceHeartbeat = false) => {
        if (isLoggingOut || !page.props.auth?.user) {
            return;
        }

        // While the warning modal is visible, only an explicit button click extends the session.
        if (showWarning.value && !forceHeartbeat) {
            return;
        }

        const now = Date.now();
        if (
            !forceHeartbeat &&
            now - lastEventRecordedMs < ACTIVITY_THROTTLE_MS
        ) {
            return;
        }

        lastEventRecordedMs = now;
        lastActivityMs = now;
        syncTimestampToStorage(now);

        if (
            forceHeartbeat ||
            now - lastHeartbeatSentMs >= HEARTBEAT_INTERVAL_MS
        ) {
            void sendHeartbeat();
        }
    };

    const performAutoLogout = async (expired = true) => {
        if (isLoggingOut) {
            return;
        }

        isLoggingOut = true;
        showWarning.value = false;

        try {
            localStorage.setItem(LOGOUT_SYNC_KEY, String(Date.now()));
        } catch {
            // Ignore storage errors.
        }

        try {
            await fetch(logout.url(), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': readXsrfToken(),
                },
            });
        } catch {
            // Proceed to login screen even if session was already invalidated.
        }

        const targetUrl = expired
            ? login.url({ query: { expired: 1 } })
            : login.url();
        window.location.assign(targetUrl);
    };

    const evaluateIdleState = () => {
        if (!page.props.auth?.user || isLoggingOut) {
            return;
        }

        const { timeoutSeconds, warningSeconds } = getTimeoutConfig();
        const elapsedSeconds = Math.floor((Date.now() - lastActivityMs) / 1000);
        const secondsLeft = Math.max(0, timeoutSeconds - elapsedSeconds);

        if (secondsLeft <= 0) {
            void performAutoLogout(true);
            return;
        }

        if (secondsLeft <= warningSeconds) {
            showWarning.value = true;
            remainingSeconds.value = secondsLeft;
        } else if (showWarning.value) {
            showWarning.value = false;
        }
    };

    const extendSession = async () => {
        if (isExtending.value || isLoggingOut) {
            return;
        }

        isExtending.value = true;
        const now = Date.now();
        lastActivityMs = now;
        lastEventRecordedMs = now;
        showWarning.value = false;
        syncTimestampToStorage(now);

        await sendHeartbeat();
        isExtending.value = false;
    };

    const logoutNow = () => {
        if (isLoggingOut) {
            return;
        }

        isLoggingOut = true;
        showWarning.value = false;
        router.post(logout.url());
    };

    const handleDomActivity = () => {
        recordActivity(false);
    };

    const handleVisibilityChange = () => {
        if (document.visibilityState === 'visible') {
            evaluateIdleState();
        }
    };

    const handleStorageSync = (event: StorageEvent) => {
        if (event.key === ACTIVITY_STORAGE_KEY && event.newValue) {
            const parsed = Number(event.newValue);
            if (Number.isFinite(parsed) && parsed > lastActivityMs) {
                lastActivityMs = parsed;
                showWarning.value = false;
            }
        }

        if (event.key === LOGOUT_SYNC_KEY && event.newValue && !isLoggingOut) {
            isLoggingOut = true;
            window.location.assign(login.url({ query: { expired: 1 } }));
        }
    };

    onMounted(() => {
        if (!page.props.auth?.user) {
            return;
        }

        const serverLastActivityMs =
            (page.props.sessionTimeout?.lastActivityAt ??
                Math.floor(Date.now() / 1000)) * 1000;
        lastActivityMs = Math.max(Date.now(), serverLastActivityMs);
        lastHeartbeatSentMs = Date.now();
        syncTimestampToStorage(lastActivityMs);

        const activityEvents: Array<keyof WindowEventMap> = [
            'pointerdown',
            'keydown',
            'mousemove',
            'scroll',
            'touchstart',
        ];

        for (const eventName of activityEvents) {
            window.addEventListener(eventName, handleDomActivity, {
                passive: true,
            });
        }

        document.addEventListener('visibilitychange', handleVisibilityChange);
        window.addEventListener('storage', handleStorageSync);

        checkIntervalId = window.setInterval(evaluateIdleState, 1000);
    });

    onUnmounted(() => {
        const activityEvents: Array<keyof WindowEventMap> = [
            'pointerdown',
            'keydown',
            'mousemove',
            'scroll',
            'touchstart',
        ];

        for (const eventName of activityEvents) {
            window.removeEventListener(eventName, handleDomActivity);
        }

        document.removeEventListener(
            'visibilitychange',
            handleVisibilityChange,
        );
        window.removeEventListener('storage', handleStorageSync);

        if (checkIntervalId !== null) {
            window.clearInterval(checkIntervalId);
            checkIntervalId = null;
        }
    });

    return {
        showWarning: readonly(showWarning),
        remainingSeconds: readonly(remainingSeconds),
        isExtending: readonly(isExtending),
        extendSession,
        logoutNow,
    };
}
