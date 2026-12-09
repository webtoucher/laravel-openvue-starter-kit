import type { DataTableFilterMetaData } from 'openvue'
import type { MenuItem as OpenVueMenuItem } from 'openvue/menuitem'
import type { LucideIcon } from '@lucide/vue'

export type OpenVueUIColorSeverity = 'success' | 'info' | 'warn' | 'error' | 'secondary'

export type OpenVueDataFilters = {
    [key: string]: DataTableFilterMetaData
}

export interface MenuItem extends OpenVueMenuItem {
    route?: string
    lucideIcon?: LucideIcon
    lucideIconClass?: string
    active?: boolean
}
