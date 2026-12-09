<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
    errors?: string | string[] | null
}>()

const errorMessages = computed(() => {
    if (!props.errors) {
        return []
    }

    return Array.isArray(props.errors) ? props.errors : [props.errors]
})
</script>

<template>
    <div
        v-if="errorMessages.length"
        class="space-y-1"
    >
        <Message
            v-for="(errorMessage, index) in errorMessages"
            :key="index"
            severity="error"
            variant="simple"
            size="small"
        >
            {{ errorMessage }}
        </Message>
    </div>
</template>
