<script setup lang="ts">
import { ListChecks, Sparkles } from '@lucide/vue';
import type { AuditSuggestion } from '@/types/audit';

defineProps<{
    suggestions: AuditSuggestion[];
}>();

function priorityBadgeClass(priority: AuditSuggestion['priority']): string {
    if (priority === 'high') {
        return 'bg-red-100 text-red-700 dark:bg-red-950/60 dark:text-red-300';
    }

    if (priority === 'medium') {
        return 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
    }

    return 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300';
}

function priorityLabel(priority: AuditSuggestion['priority']): string {
    if (priority === 'high') return 'High Impact';
    if (priority === 'medium') return 'Medium Impact';
    return 'Quick Win';
}

function cardBorderClass(priority: AuditSuggestion['priority']): string {
    if (priority === 'high') return 'border-l-red-500';
    if (priority === 'medium') return 'border-l-amber-500';
    return 'border-l-blue-500';
}
</script>

<template>
    <section
        aria-label="Improvement Suggestions"
        class="flex flex-col gap-4 rounded-xl border border-sidebar-border/70 p-4 md:p-6 dark:border-sidebar-border"
    >
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2">
                <ListChecks class="text-primary h-5 w-5" />
                <h2 class="text-lg font-semibold tracking-tight">
                    Improvement Suggestions &amp; Action Plan
                </h2>
            </div>
            <p class="text-muted-foreground text-xs">
                Prioritized steps to improve Performance, On-Page SEO, and overall score
            </p>
        </div>

        <div class="grid gap-3">
            <div
                v-for="item in suggestions"
                :key="item.step"
                class="rounded-lg border border-l-4 border-sidebar-border/70 p-4 dark:border-sidebar-border"
                :class="cardBorderClass(item.priority)"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="bg-foreground text-background rounded px-2 py-0.5 text-xs font-bold tabular-nums">
                            Step {{ String(item.step).padStart(2, '0') }}
                        </span>
                        <h3 class="font-semibold">{{ item.title }}</h3>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="bg-muted text-muted-foreground rounded-full px-2.5 py-0.5 text-xs font-medium">
                            {{ item.category }}
                        </span>
                        <span
                            class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="priorityBadgeClass(item.priority)"
                        >
                            {{ priorityLabel(item.priority) }}
                        </span>
                    </div>
                </div>

                <p class="text-muted-foreground mt-2 text-xs">
                    <span class="text-foreground font-medium">Current:</span>
                    {{ item.current }}
                </p>

                <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm">
                    <li v-for="(stepText, idx) in item.steps" :key="idx">
                        {{ stepText }}
                    </li>
                </ol>

                <div class="mt-3 flex items-center gap-1.5 rounded-md bg-blue-50 px-3 py-1.5 text-xs text-blue-900 dark:bg-blue-950/40 dark:text-blue-200">
                    <Sparkles class="h-3.5 w-3.5 shrink-0" />
                    <span><strong>Expected Impact:</strong> {{ item.impact }}</span>
                </div>
            </div>
        </div>
    </section>
</template>
