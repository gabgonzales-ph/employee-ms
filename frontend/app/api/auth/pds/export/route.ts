import { cookies } from "next/headers";

// GET /api/auth/pds/export: fetches the PDF from Laravel and passes it to the browser.
export async function GET() {
  const token = (await cookies()).get("ems_token")?.value;

  if (!token) {
    return Response.json({ message: "Unauthenticated." }, { status: 401 });
  }

  try {
    const res = await fetch(`${process.env.API_URL}/api/pds/export`, {
      headers: { Authorization: `Bearer ${token}`, Accept: "application/json" },
      cache: "no-store",
    });

    // Pass the PDF (or Laravel's error) through, keeping only the headers the browser needs.
    const headers = new Headers({ "Cache-Control": "no-store, private" });
    for (const name of ["Content-Type", "Content-Disposition"]) {
      const value = res.headers.get(name);
      if (value) headers.set(name, value);
    }

    return new Response(res.body, { status: res.status, headers });
  } catch {
    return Response.json({ message: "Server unreachable." }, { status: 502 });
  }
}