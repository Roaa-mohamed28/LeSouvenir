/* Polyfills للبيئة Node في اختبارات الوحدة (بدون jsdom). */
class MemoryStorage {
  private store = new Map<string, string>();

  getItem(key: string): string | null {
    return this.store.has(key) ? this.store.get(key)! : null;
  }

  setItem(key: string, value: string): void {
    this.store.set(key, String(value));
  }

  removeItem(key: string): void {
    this.store.delete(key);
  }

  clear(): void {
    this.store.clear();
  }
}

const storage = new MemoryStorage();

(globalThis as Record<string, unknown>).localStorage ??= storage;
(globalThis as Record<string, unknown>).sessionStorage ??= storage;

// vitest/node لا يوفر window كاملًا — نربطه بالـglobal (Node 22 يوفر dispatchEvent)
(globalThis as Record<string, unknown>).window = globalThis;

if (typeof globalThis.dispatchEvent !== "function") {
  const target = new EventTarget();
  (globalThis as Record<string, unknown>).dispatchEvent = target.dispatchEvent.bind(target);
  (globalThis as Record<string, unknown>).addEventListener = target.addEventListener.bind(target);
  (globalThis as Record<string, unknown>).removeEventListener = target.removeEventListener.bind(target);
}

// CustomEvent للـ"ls:unauthorized" — متوفر في Node 16+ عبر globalThis
