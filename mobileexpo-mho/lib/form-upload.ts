import { Platform } from "react-native";

import { notifySessionExpired } from "@/lib/session-guard";

export type FormDataPostResult = {
  ok: boolean;
  status: number;
  /** Parsed JSON body, or {} when the response had none. */
  data: any;
};

/**
 * POST a multipart body to the API.
 *
 * A file picked on native is held as React Native's proprietary FormData part
 * (`{ uri, name, type }`). React Native's own XMLHttpRequest streams that part
 * to the native networking layer, but the global `fetch` on native is Expo's
 * WinterCG fetch, whose serializer cannot read it: it either throws
 * "Unsupported FormDataPart implementation" for a file reference, or fails
 * Android's file-permission check when handed an expo-file-system File. So
 * uploads go through XMLHttpRequest on native and stay on `fetch` on web.
 */
export async function postFormData(
  url: string,
  formData: FormData,
  token: string,
): Promise<FormDataPostResult> {
  return sendFormData("POST", url, formData, token);
}

/** PUT variant of {@link postFormData}, used to attach a document to an
 *  existing verification request. */
export async function putFormData(
  url: string,
  formData: FormData,
  token: string,
): Promise<FormDataPostResult> {
  return sendFormData("PUT", url, formData, token);
}

async function sendFormData(
  method: "POST" | "PUT",
  url: string,
  formData: FormData,
  token: string,
): Promise<FormDataPostResult> {
  if (Platform.OS === "web") {
    const response = await fetch(url, {
      method,
      headers: {
        Accept: "application/json",
        Authorization: `Bearer ${token}`,
      },
      body: formData,
    });
    const data = await response.json().catch(() => ({}));
    if (response.status === 401) {
      notifySessionExpired();
    }
    return { ok: response.ok, status: response.status, data };
  }

  return new Promise<FormDataPostResult>((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open(method, url);
    // Only the accept header and the bearer token. The multipart content type
    // and its boundary are set by the native layer from the FormData itself.
    xhr.setRequestHeader("Accept", "application/json");
    xhr.setRequestHeader("Authorization", `Bearer ${token}`);
    xhr.onload = () => {
      let data: any = {};
      try {
        data = xhr.responseText ? JSON.parse(xhr.responseText) : {};
      } catch {
        data = {};
      }
      const ok = xhr.status >= 200 && xhr.status < 300;
      if (xhr.status === 401) {
        notifySessionExpired();
      }
      resolve({ ok, status: xhr.status, data });
    };
    xhr.onerror = () => reject(new Error("The upload request failed."));
    xhr.ontimeout = () => reject(new Error("The upload request timed out."));
    xhr.send(formData);
  });
}
