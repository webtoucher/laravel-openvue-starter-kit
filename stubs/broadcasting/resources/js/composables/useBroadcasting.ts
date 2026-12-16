import { onMounted, onUnmounted, ref } from 'vue'
import { useToast } from 'openvue/usetoast'

export type BroadcastScope = 'global' | 'browser' | 'tab'

const toastSeverities = ['success', 'info', 'warn', 'error', 'secondary', 'contrast'] as const
type ToastSeverity = typeof toastSeverities[number]

export interface BroadcastIdentity {
    browserId: string
    tabId: string
    browserToken: string
    tabToken: string
    channels: {
        global: string
        browser: string
        tab: string
    }
}

export interface BroadcastMessage {
    id: number
    command: string
    payload: unknown
    sentAt: string
    scope: BroadcastScope
    receivedAt: string
}

interface BroadcastAuthResponse {
    auth: string
    channel_data?: string
}

interface BroadcastChannelClient {
    listen(event: string, callback: (payload: unknown) => void): BroadcastChannelClient
}

interface BroadcastEchoClient {
    channel(name: string): BroadcastChannelClient
    private(name: string): BroadcastChannelClient
    leave(name: string): void
}

const STORAGE_KEY = 'broadcasting.identity'

let echo: BroadcastEchoClient | null = null
let currentIdentity: BroadcastIdentity | null = null
let messageId = 0
let loggingOut = false

function envString(name: string, fallback = ''): string {
    const value = import.meta.env[name] as unknown

    return typeof value === 'string' ? value : fallback
}

function csrfToken(): string {
    const meta = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')

    return meta?.content ?? ''
}

function readStoredTabToken(): string | null {
    try {
        const raw = sessionStorage.getItem(STORAGE_KEY)

        if (! raw) {
            return null
        }

        const parsed: unknown = JSON.parse(raw)

        if (typeof parsed === 'object' && parsed !== null && 'tabToken' in parsed && typeof parsed.tabToken === 'string') {
            return parsed.tabToken
        }
    } catch {
        return null
    }

    return null
}

function isBroadcastIdentity(value: unknown): value is BroadcastIdentity {
    if (typeof value !== 'object' || value === null) {
        return false
    }

    const data = value as Record<string, unknown>
    const channels = data.channels

    if (typeof channels !== 'object' || channels === null) {
        return false
    }

    const channelData = channels as Record<string, unknown>

    return ['browserId', 'tabId', 'browserToken', 'tabToken'].every((key) => typeof data[key] === 'string')
        && ['global', 'browser', 'tab'].every((key) => typeof channelData[key] === 'string')
}

async function fetchIdentity(): Promise<BroadcastIdentity> {
    const headers: Record<string, string> = { Accept: 'application/json' }
    const tabToken = readStoredTabToken()

    if (tabToken) {
        headers['X-Broadcasting-Tab-Token'] = tabToken
    }

    const response = await fetch('/broadcasting/identity', {
        method: 'GET',
        credentials: 'same-origin',
        headers,
    })

    if (! response.ok) {
        throw new Error(`Unable to load broadcasting identity (HTTP ${response.status}).`)
    }

    const data: unknown = await response.json()

    if (! isBroadcastIdentity(data)) {
        throw new Error('Invalid broadcasting identity response.')
    }

    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(data))

    return data
}

async function authorizeChannel(socketId: string, channelName: string): Promise<BroadcastAuthResponse> {
    if (! currentIdentity) {
        throw new Error('Broadcasting identity is not ready.')
    }

    const token = channelName === `private-${currentIdentity.channels.tab}`
        ? currentIdentity.tabToken
        : currentIdentity.browserToken

    const response = await fetch('/broadcasting/auth', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify({
            socket_id: socketId,
            channel_name: channelName,
            token,
        }),
    })

    if (! response.ok) {
        throw new Error(`Broadcasting authorization failed (HTTP ${response.status}).`)
    }

    return await response.json() as BroadcastAuthResponse
}

async function loadEcho(): Promise<BroadcastEchoClient> {
    if (echo) {
        return echo
    }

    const [{ default: Echo }, { default: Pusher }] = await Promise.all([
        import('laravel-echo'),
        import('pusher-js'),
    ])

    ;(window as Window & { Pusher?: typeof Pusher }).Pusher = Pusher

    const port = envString('VITE_REVERB_PORT', '443')

    echo = new Echo({
        broadcaster: 'reverb',
        key: envString('VITE_REVERB_APP_KEY'),
        wsHost: envString('VITE_REVERB_HOST', window.location.hostname),
        wsPort: Number(port),
        wssPort: Number(port),
        forceTLS: envString('VITE_REVERB_SCHEME', 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
        authorizer: (channel: { name: string }) => ({
            authorize: (
                socketId: string,
                callback: (error: Error | null, auth: BroadcastAuthResponse | null) => void,
            ) => {
                authorizeChannel(socketId, channel.name)
                    .then((auth) => callback(null, auth))
                    .catch((exception: unknown) => {
                        callback(exception instanceof Error ? exception : new Error(String(exception)), null)
                    })
            },
        }),
    }) as unknown as BroadcastEchoClient

    return echo
}

function toToastSeverity(value: unknown): ToastSeverity {
    if (typeof value !== 'string') {
        return 'info'
    }

    const normalized = value.trim().toLowerCase()

    return (toastSeverities as readonly string[]).includes(normalized)
        ? normalized as ToastSeverity
        : 'info'
}

function toToastContent(payload: unknown): { title: string; text: string; severity: ToastSeverity } | null {
    if (typeof payload !== 'object' || payload === null) {
        return null
    }

    const data = payload as Record<string, unknown>

    if (typeof data.title !== 'string' || typeof data.text !== 'string') {
        return null
    }

    const title = data.title.trim()
    const text = data.text.trim()

    if (title === '' || text === '') {
        return null
    }

    return {
        title,
        text,
        severity: toToastSeverity(data.severity),
    }
}

async function logoutAndRedirect(): Promise<void> {
    if (loggingOut) {
        return
    }

    loggingOut = true

    await fetch('/logout', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'X-CSRF-TOKEN': csrfToken(),
        },
        redirect: 'manual',
    }).catch(() => undefined)

    window.location.assign('/login')
}

function toMessage(scope: BroadcastScope, raw: unknown): BroadcastMessage | null {
    if (typeof raw !== 'object' || raw === null || ! ('command' in raw)) {
        return null
    }

    const data = raw as Record<string, unknown>

    if (typeof data.command !== 'string') {
        return null
    }

    return {
        id: ++messageId,
        command: data.command,
        payload: data.payload ?? null,
        sentAt: typeof data.sentAt === 'string' ? data.sentAt : '',
        scope,
        receivedAt: new Date().toISOString(),
    }
}

export function useBroadcasting() {
    const toast = useToast()
    const identity = ref<BroadcastIdentity | null>(null)
    const messages = ref<BroadcastMessage[]>([])
    const error = ref<string | null>(null)
    let active = true

    const handleMessage = (scope: BroadcastScope) => (raw: unknown) => {
        const message = toMessage(scope, raw)

        if (! message) {
            return
        }

        messages.value.unshift(message)

        if (messages.value.length > 50) {
            messages.value.length = 50
        }

        if (message.command === 'message') {
            const content = toToastContent(message.payload)

            if (content) {
                toast.add({
                    severity: content.severity,
                    summary: content.title,
                    detail: content.text,
                    life: 5000,
                })
            }
        }

        if (message.command === 'kick') {
            void logoutAndRedirect()
        }
    }

    onMounted(async () => {
        try {
            const loadedIdentity = await fetchIdentity()

            if (! active) {
                return
            }

            currentIdentity = loadedIdentity
            identity.value = loadedIdentity

            const client = await loadEcho()

            if (! active) {
                return
            }

            client.channel(loadedIdentity.channels.global)
                .listen('.command', handleMessage('global'))
            client.private(loadedIdentity.channels.browser)
                .listen('.command', handleMessage('browser'))
            client.private(loadedIdentity.channels.tab)
                .listen('.command', handleMessage('tab'))
        } catch (exception: unknown) {
            error.value = exception instanceof Error ? exception.message : String(exception)
        }
    })

    onUnmounted(() => {
        active = false

        if (! echo || ! identity.value) {
            return
        }

        echo.leave(identity.value.channels.global)
        echo.leave(identity.value.channels.browser)
        echo.leave(identity.value.channels.tab)
    })

    return {
        identity,
        messages,
        error,
    }
}
