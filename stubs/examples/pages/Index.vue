<script setup lang="ts">
import { ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { route } from '@/utils/route'

const name = ref('')
const notifications = ref(true)

const breadcrumbs = [
    { label: 'Dashboard', route: route('dashboard') },
    { label: 'Components' },
]
</script>

<template>
    <AppLayout
        title="Components"
        description="Example OpenVue components included with the starter kit."
        :breadcrumbs
    >
        <div class="grid gap-4 md:gap-6 lg:grid-cols-2">
            <Card>
                <template #title>
                    Buttons
                </template>
                <template #subtitle>
                    Common button variants and severities.
                </template>
                <template #content>
                    <div class="flex flex-wrap gap-3">
                        <Button label="Primary" />
                        <Button
                            label="Secondary"
                            severity="secondary"
                        />
                        <Button
                            label="Success"
                            severity="success"
                        />
                        <Button
                            label="Outlined"
                            variant="outlined"
                        />
                        <Button
                            label="Text"
                            text
                        />
                        <Button
                            label="Raised"
                            raised
                        />
                    </div>
                </template>
            </Card>

            <Card>
                <template #title>
                    Tags
                </template>
                <template #subtitle>
                    Compact status and metadata labels.
                </template>
                <template #content>
                    <div class="flex flex-wrap gap-3">
                        <Tag
                            value="Default"
                            severity="secondary"
                        />
                        <Tag
                            value="Info"
                            severity="info"
                        />
                        <Tag
                            value="Success"
                            severity="success"
                        />
                        <Tag
                            value="Warning"
                            severity="warn"
                        />
                        <Tag
                            value="Error"
                            severity="error"
                        />
                    </div>
                </template>
            </Card>

            <Card>
                <template #title>
                    Form controls
                </template>
                <template #subtitle>
                    Inputs and binary controls with two-way binding.
                </template>
                <template #content>
                    <div class="flex flex-col gap-4">
                        <div class="flex flex-col gap-2">
                            <label for="example-name">Name</label>
                            <InputText
                                id="example-name"
                                v-model="name"
                                placeholder="Type your name"
                                fluid
                            />
                        </div>

                        <div class="flex items-center gap-2">
                            <Checkbox
                                v-model="notifications"
                                inputId="example-notifications"
                                :binary="true"
                            />
                            <label for="example-notifications">Enable notifications</label>
                        </div>
                    </div>
                </template>
            </Card>

            <Card>
                <template #title>
                    Messages
                </template>
                <template #subtitle>
                    Inline feedback for different states.
                </template>
                <template #content>
                    <div class="flex flex-col gap-3">
                        <Message
                            severity="info"
                            :closable="false"
                        >
                            Informational message.
                        </Message>
                        <Message
                            severity="success"
                            :closable="false"
                        >
                            Success message.
                        </Message>
                        <Message
                            severity="warn"
                            :closable="false"
                        >
                            Warning message.
                        </Message>
                        <Message
                            severity="error"
                            :closable="false"
                        >
                            Error message.
                        </Message>
                    </div>
                </template>
            </Card>
        </div>
    </AppLayout>
</template>
