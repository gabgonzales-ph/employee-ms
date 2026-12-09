import { cookies } from "next/headers";
import { NextResponse } from "next/server";

export async function POST(request: Request) {
  try {
    // Read the JSON the browser sent (email, password)
    const BODY = await request.json();

    // Forward it to Laravel, server to server
    const RES = await fetch(`${process.env.API_URL}/api/login`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify(BODY),
    });

    // Read Laravel's JSON reply
    const DATA = await RES.json();

    // If Laravel rejected it, pass back the same status and body so 401, 422 and 429
    // and the one generic "invalid credentials" message reach the form unchanged.
    // On 429, also copy the Retry-After header.
    if (!RES.ok) {
      const RETRY_AFTER = RES.headers.get("Retry-After");

      return NextResponse.json(DATA, {
        status: RES.status,
        headers: RETRY_AFTER ? { "Retry-After": RETRY_AFTER } : undefined,
      });
    }

    // Save the token in an httpOnly cookie.
    // maxAge is 8 hours in seconds, matching the 480-minute Sanctum expiry.
    (await cookies()).set("ems_token", DATA.token, {
      httpOnly: true,
      secure: process.env.NODE_ENV === "production",
      sameSite: "lax",
      path: "/",
      maxAge: 60 * 60 * 8,
    });

    // Send back only the role so the page knows where to redirect. Never send the token.
    return NextResponse.json({ role: DATA.role });
  } catch {
    // Use the "message" key, the same shape Laravel uses, so the form reads one key for every failure
    return NextResponse.json(
      { message: "Unable to reach the server. Please try again later." },
      { status: 502 }
    );
  }
}