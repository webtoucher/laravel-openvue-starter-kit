<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { route } from '@/utils/route'
import { useBroadcasting, type BroadcastScope } from '@/composables/useBroadcasting'

const { identity, messages, error } = useBroadcasting()

const breadcrumbs = [
    { label: 'Dashboard', route: route('dashboard') },
    { label: 'Broadcasting' },
]

const scopeLabels: Record<BroadcastScope, string> = {
    global: 'All clients',
    browser: 'Browser',
    tab: 'Tab',
}

const scopeSeverities: Record<BroadcastScope, 'secondary' | 'info' | 'success'> = {
    global: 'secondary',
    browser: 'info',
    tab: 'success',
}
</script>

<template>
    <AppLayout
        title="Broadcasting"
        description="Receive server commands in this browser, in a single tab, or across all clients."
        :breadcrumbs
    >
        <div class="grid gap-4 md:gap-6">
            <Card>
                <template #title>
                    Client identity
                </template>
                <template #subtitle>
                    Use these IDs with the app:broadcast command.
                </template>
                <template #content>
                    <Message
                        v-if="error"
                        severity="error"
                        :closable="false"
                    >
                        {{ error }}
                    </Message>
                    <div
                        v-else-if="identity"
                        class="flex flex-col gap-4"
                    >
                        <dl class="grid gap-4 sm:grid-cols-2">
                            <div class="flex flex-col gap-1">
                                <dt class="text-sm text-muted-color">
                                    Browser ID
                                </dt>
                                <dd class="m-0">
                                    <code>{{ identity.browserId }}</code>
                                </dd>
                            </div>
                            <div class="flex flex-col gap-1">
                                <dt class="text-sm text-muted-color">
                                    Tab ID
                                </dt>
                                <dd class="m-0">
                                    <code>{{ identity.tabId }}</code>
                                </dd>
                            </div>
                        </dl>
                        <div class="flex flex-col gap-1 text-sm">
                            <div class="flex flex-col gap-1">
                                <span class="text-muted-color">All clients:</span>
                                <code class="overflow-auto">ddev artisan app:broadcast ping</code>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span class="text-muted-color">This browser:</span>
                                <code class="overflow-auto">ddev artisan app:broadcast highlight --browser={{ identity.browserId }}</code>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span class="text-muted-color">This tab:</span>
                                <code class="overflow-auto">ddev artisan app:broadcast focus --tab={{ identity.tabId }}</code>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span class="text-muted-color">Message all clients:</span>
                                <code class="overflow-auto">ddev artisan app:broadcast message --title="Notice" --text="Hello from the server" --severity=success</code>
                            </div>
                            <div class="flex flex-col gap-1">
                                <span class="text-muted-color">Kick this tab:</span>
                                <code class="overflow-auto">ddev artisan app:broadcast kick --tab={{ identity.tabId }}</code>
                            </div>
                        </div>
                    </div>
                    <p
                        v-else
                        class="m-0 text-muted-color"
                    >
                        Connecting...
                    </p>
                </template>
            </Card>

            <Card>
                <template #title>
                    Received commands
                </template>
                <template #subtitle>
                    The latest commands sent to this page.
                </template>
                <template #content>
                    <Message
                        v-if="! messages.length"
                        severity="secondary"
                        :closable="false"
                    >
                        No commands received yet.
                    </Message>
                    <div
                        v-else
                        class="flex flex-col gap-4"
                    >
                        <div
                            v-for="message in messages"
                            :key="message.id"
                            class="flex flex-col gap-2 border border-surface-200 dark:border-surface-700 rounded-lg p-4"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold">{{ message.command }}</span>
                                <Tag
                                    :value="scopeLabels[message.scope]"
                                    :severity="scopeSeverities[message.scope]"
                                />
                                <span class="text-sm text-muted-color">{{ new Date(message.receivedAt).toLocaleTimeString() }}</span>
                            </div>
                            <pre
                                v-if="message.payload !== null"
                                class="m-0 text-sm overflow-auto"
                            >{{ JSON.stringify(message.payload, null, 2) }}</pre>
                        </div>
                    </div>
                </template>
            </Card>
        </div>
    </AppLayout>
</template>
