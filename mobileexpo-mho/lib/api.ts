/**
 * Central API configuration for the MHO mobile app.
 *
 * - Set EXPO_PUBLIC_API_BASE_URL in .env to point the app at a specific
 *   server (e.g. http://192.168.0.100:8000/api). When unset, this falls
 *   back to localhost for local development.
 * - Import API_BASE_URL / APP_BASE_URL from here instead of redefining
 *   them in each screen.
 */
export const API_BASE_URL = (
  process.env.EXPO_PUBLIC_API_BASE_URL ?? "http://localhost:8000/api"
).replace(/\/+$/, "");

export const APP_BASE_URL = API_BASE_URL.replace(/\/api$/, "");
