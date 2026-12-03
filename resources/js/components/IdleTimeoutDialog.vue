<script setup lang="ts">
import { ClockAlert } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useIdleLogout } from '@/composables/useIdleLogout';

const { showWarning, remainingSeconds, isExtending, extendSession, logoutNow } =
    useIdleLogout();

const formattedCountdown = computed(() => {
    const mins = Math.floor(remainingSeconds.value / 60);
    const secs = remainingSeconds.value % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});
</script>

<template>
    <Dialog :open="showWarning">
        <DialogContent
            class="sm:max-w-md"
            @escape-key-down.prevent
            @pointer-down-outside.prevent
            @interact-outside.prevent
        >
            <DialogHeader>
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-amber-500/12 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300"
                    >
                        <ClockAlert class="size-5" />
                    </div>
                    <div>
                        <DialogTitle>Sesi akan berakhir otomatis</DialogTitle>
                        <DialogDescription>
                            Tidak ada aktivitas terdeteksi selama 14 menit
                            terakhir.
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <div
                class="flex items-center justify-between rounded-lg border border-border bg-muted/50 px-4 py-3"
            >
                <span class="text-sm text-muted-foreground">
                    Auto-logout dalam
                </span>
                <span
                    class="font-mono text-lg font-semibold tracking-tight text-foreground tabular-nums"
                >
                    {{ formattedCountdown }}
                </span>
            </div>

            <DialogFooter class="gap-2 sm:gap-2">
                <Button type="button" variant="outline" @click="logoutNow">
                    Keluar Sekarang
                </Button>
                <Button
                    type="button"
                    :disabled="isExtending"
                    @click="extendSession"
                >
                    {{ isExtending ? 'Memperbarui...' : 'Lanjutkan Sesi' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
