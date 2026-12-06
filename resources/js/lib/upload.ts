export type UploadedImage = { id: number; url: string; width: number | null; height: number | null };

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

/**
 * Sube una imagen a la biblioteca de medios del panel (POST /panel/media).
 */
export async function uploadImage(file: File): Promise<UploadedImage> {
    const body = new FormData();
    body.append('file', file);

    const response = await fetch('/panel/media', {
        method: 'POST',
        body,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
    });

    if (!response.ok) {
        const data = await response.json().catch(() => null);
        throw new Error(data?.errors?.file?.[0] ?? data?.message ?? 'No se pudo subir la imagen.');
    }

    return response.json();
}
