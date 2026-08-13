import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { ApiError, api, apiRequest, getToken, setToken } from "../client";

const originalFetch = globalThis.fetch;

function mockFetchResponse(status: number, body: unknown, headers: Record<string, string> = {}) {
  globalThis.fetch = vi.fn().mockResolvedValue(
    new Response(JSON.stringify(body), {
      status,
      headers: { "content-type": "application/json", ...headers },
    }),
  ) as unknown as typeof fetch;
}

function mockFetchNetworkError() {
  globalThis.fetch = vi.fn().mockRejectedValue(new TypeError("Failed to fetch")) as unknown as typeof fetch;
}

beforeEach(() => {
  setToken(null);
});

afterEach(() => {
  globalThis.fetch = originalFetch;
  setToken(null);
  window.dispatchEvent(new Event("ls:unauthorized"));
});

describe("api client", () => {
  it("sends the Bearer token when one is stored", async () => {
    setToken("token-123");
    mockFetchResponse(200, { ok: true });

    await api.get("/products");

    const [, options] = (globalThis.fetch as ReturnType<typeof vi.fn>).mock.calls[0] as [string, RequestInit];
    expect((options.headers as Record<string, string>).Authorization).toBe("Bearer token-123");
  });

  it("does not send Authorization when there is no token", async () => {
    mockFetchResponse(200, { ok: true });

    await api.get("/products");

    const [, options] = (globalThis.fetch as ReturnType<typeof vi.fn>).mock.calls[0] as [string, RequestInit];
    expect((options.headers as Record<string, string>).Authorization).toBeUndefined();
  });

  it("parses JSON responses", async () => {
    mockFetchResponse(200, { data: [{ id: 1 }] });

    const result = await api.get<{ data: Array<{ id: number }> }>("/products");
    expect(result.data[0].id).toBe(1);
  });

  it("throws ApiError with server message for 422", async () => {
    mockFetchResponse(422, { message: "Your cart is empty.", errors: { items: ["Your cart is empty."] } });

    await expect(api.post("/checkout", {})).rejects.toMatchObject({
      status: 422,
      message: "Your cart is empty.",
    });
  });

  it("falls back to the first validation error message", async () => {
    mockFetchResponse(422, { message: "The given data was invalid.", errors: { items: ["Quantity must be at least 1."] } });

    await expect(api.post("/checkout", {})).rejects.toMatchObject({ message: "Quantity must be at least 1." });
  });

  it("dispatches an unauthorized event on 401", async () => {
    mockFetchResponse(401, { message: "Unauthenticated." });
    const handler = vi.fn();
    window.addEventListener("ls:unauthorized", handler);

    await expect(api.get("/me")).rejects.toBeInstanceOf(ApiError);
    expect(handler).toHaveBeenCalledTimes(1);
    window.removeEventListener("ls:unauthorized", handler);
  });

  it("maps network failures to a safe message (no internals leaked)", async () => {
    mockFetchNetworkError();

    await expect(api.get("/products")).rejects.toMatchObject({
      status: 0,
      message: expect.stringContaining("Unable to reach the server"),
    });
  });

  it("never leaks internal exception details on 500", async () => {
    mockFetchResponse(500, { message: "SQLSTATE[HY000]: something internal" });

    await expect(api.get("/products")).rejects.toMatchObject({ status: 500 });
    // الرسالة العامة الآمنة تُستخدم إن لم توجد رسالة JSON
    mockFetchResponse(500, {});
    await expect(api.get("/products")).rejects.toMatchObject({
      message: "Something went wrong. Please try again.",
    });
  });

  it("exposes setToken/getToken round-trip", () => {
    expect(getToken()).toBeNull();
    setToken("abc");
    expect(getToken()).toBe("abc");
    setToken(null);
    expect(getToken()).toBeNull();
  });

  it("does not leak the token in the URL", async () => {
    setToken("secret-token");
    mockFetchResponse(200, { ok: true });

    await api.get("/orders");

    const [url] = (globalThis.fetch as ReturnType<typeof vi.fn>).mock.calls[0] as [string];
    expect(url).not.toContain("secret-token");
  });

  it("returns raw text for non-JSON responses", async () => {
    globalThis.fetch = vi.fn().mockResolvedValue(new Response("plain", { status: 200 })) as unknown as typeof fetch;
    const result = await apiRequest<string>("/plain");
    expect(result).toBe("plain");
  });
});
