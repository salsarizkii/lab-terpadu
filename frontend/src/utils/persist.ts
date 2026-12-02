const PREFIX = 'lab_persist:'

export function readSession<T>(key: string): T | null {
  try {
    const raw = sessionStorage.getItem(PREFIX + key)
    return raw ? (JSON.parse(raw) as T) : null
  } catch {
    return null
  }
}

export function writeSession(key: string, value: unknown): void {
  try {
    sessionStorage.setItem(PREFIX + key, JSON.stringify(value))
  } catch {
  }
}

export function clearSession(key: string): void {
  try {
    sessionStorage.removeItem(PREFIX + key)
  } catch {
  }
}
