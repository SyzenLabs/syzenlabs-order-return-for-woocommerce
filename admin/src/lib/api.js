export async function api(path, { signal, ...options } = {}) {
  const response = await fetch(window.syzermaAdmin.restUrl + path, {
    credentials: "same-origin",
    signal,
    ...options,
    headers: {
      "Content-Type": "application/json",
      "X-WP-Nonce": window.syzermaAdmin.nonce,
      ...options.headers,
    },
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    const error = new Error(
      data.message || `Request failed (${response.status})`,
    );
    error.status = response.status;
    error.code = data.code;
    throw error;
  }
  return data;
}

export const post = (path, data) =>
  api(path, { method: "POST", body: JSON.stringify(data) });
export const bootstrapQuery = {
  queryKey: ["bootstrap"],
  queryFn: ({ signal }) => api("bootstrap", { signal }),
  staleTime: 30_000,
};
