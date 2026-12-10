import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import { apiClient } from '@/api/client'

let echoInstance = null
let activeToken = null

function parsePort(rawValue, scheme) {
  const defaultPort = scheme === 'https' ? 443 : 8080
  const parsed = Number(rawValue)
  return Number.isFinite(parsed) && parsed > 0 ? parsed : defaultPort
}

export function disconnectEcho() {
  if (echoInstance) {
    try {
      echoInstance.disconnect()
    } catch {
      // Abaikan error saat memutus koneksi WebSocket yang belum terbuka penuh
    }
  }
  echoInstance = null
  activeToken = null
}

export function getEchoClient(token) {
  if (!token) {
    disconnectEcho()
    return null
  }

  if (echoInstance && activeToken === token) {
    return echoInstance
  }

  disconnectEcho()

  if (typeof window !== 'undefined') {
    window.Pusher = Pusher
  }

  const isDev = Boolean(import.meta.env.DEV)
  const appKey = import.meta.env.VITE_REVERB_APP_KEY || (isDev ? 'petcare-reverb-key' : '')
  const wsHost = import.meta.env.VITE_REVERB_HOST || (isDev ? 'localhost' : '')

  if (!appKey || !wsHost) {
    return null
  }

  const scheme = import.meta.env.VITE_REVERB_SCHEME || (isDev ? 'http' : 'https')
  const port = parsePort(import.meta.env.VITE_REVERB_PORT, scheme)

  echoInstance = new Echo({
    broadcaster: 'reverb',
    key: appKey,
    wsHost,
    wsPort: port,
    wssPort: port,
    forceTLS: scheme === 'https',
    enabledTransports: ['ws', 'wss'],
    authorizer: (channel) => ({
      authorize: (socketId, callback) => {
        apiClient
          .post('/broadcasting/auth', {
            socket_id: socketId,
            channel_name: channel.name,
          })
          .then((response) => callback(null, response.data))
          .catch((error) => callback(error))
      },
    }),
  })
  activeToken = token

  return echoInstance
}

export const createEchoClient = getEchoClient
