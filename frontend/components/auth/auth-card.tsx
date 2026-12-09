"use client";

import Image from "next/image";
import { useState } from "react";
import { useRouter } from "next/navigation";
import { User } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { PasswordInput } from "@/components/auth/password-input";

export default function AuthCard() {
  const router = useRouter();

  // Form mode
  const [MODE, setMODE] = useState<"login" | "signup">("login");
  const isLogin = MODE === "login";

  // Form inputs
  const [EMAIL, setEMAIL] = useState("");
  const [PASSWORD, setPASSWORD] = useState("");
  const [PASSWORD_CONFIRMATION, setPASSWORD_CONFIRMATION] = useState("");

  // Form states
  const [ERROR, setERROR] = useState("");
  const [LOADING, setLOADING] = useState(false);

  async function handleLogin(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();

    setERROR("");
    setLOADING(true);

    try {
      const RES = await fetch("/api/auth/login", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({
          email: EMAIL,
          password: PASSWORD,
        }),
      });

      const DATA = await RES.json();

      // Handle Laravel authentication errors
      if (!RES.ok) {
        const WAIT = RES.headers.get("Retry-After");

        setERROR(
          RES.status === 429
            ? `Too many attempts. Try again in ${WAIT ?? "a few"} seconds.`
            : DATA.message ?? "Login failed. Please try again."
        );

        return;
      }

      // Redirect based on user role
      if (DATA.role === "user") {
        router.push("/dashboard");
      } else if (DATA.role === "admin" || DATA.role === "super_admin") {
        router.push("/employees");
      } else {
        setERROR("Invalid user role. Please contact the administrator.");
      }
    } catch {
      setERROR("Unable to reach the server. Please try again.");
    } finally {
      setLOADING(false);
    }
  }

  // Sign-up placeholder (the API call comes in the next step)
  function handleSignup(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();

    setERROR("");

    if (PASSWORD !== PASSWORD_CONFIRMATION) {
      setERROR("Passwords do not match.");
      return;
    }

    setERROR("Sign-up is not available yet.");
  }

  return (
    <main className="flex min-h-screen items-center justify-center bg-white p-4">
      <div className="w-full max-w-sm rounded-lg bg-white p-8 shadow-lg">
        {/* Official seal */}
        <Image
          src="/seal.webp"
          alt="City of San Pablo official seal"
          width={72}
          height={72}
          className="mx-auto"
          priority
        />

        {/* Heading */}
        <h1 className="mt-6 text-xl">
          <span className="block">Welcome to</span>
          <span className="block font-bold">City Government of San Pablo</span>
        </h1>

        <p className="mt-2 text-sm text-muted-foreground">
          {isLogin ? "Login to your account here." : "Sign up an account here."}
        </p>

        {/* Authentication form */}
        <form
          onSubmit={isLogin ? handleLogin : handleSignup}
          className="mt-4 space-y-3"
        >
          {/* Email */}
          <div className="relative">
            <User className="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              type="email"
              name="email"
              placeholder="Email address"
              autoComplete="email"
              className="pl-9"
              value={EMAIL}
              onChange={(e) => setEMAIL(e.target.value)}
              disabled={LOADING}
            />
          </div>

          {/* Password */}
          <PasswordInput
            name="password"
            placeholder="Password"
            autoComplete={isLogin ? "current-password" : "new-password"}
            value={PASSWORD}
            onChange={(e) => setPASSWORD(e.target.value)}
            disabled={LOADING}
          />

          {/* Confirm password */}
          {!isLogin && (
            <PasswordInput
              name="password_confirmation"
              placeholder="Confirm Password"
              autoComplete="new-password"
              value={PASSWORD_CONFIRMATION}
              onChange={(e) => setPASSWORD_CONFIRMATION(e.target.value)}
              disabled={LOADING}
            />
          )}

          {/* Forgot password */}
          {isLogin && (
            <div className="text-right">
              <button
                type="button"
                className="text-xs text-primary hover:underline"
              >
                Forgot password?
              </button>
            </div>
          )}

          {/* Error message */}
          {ERROR && (
            <p role="alert" className="text-sm text-destructive">
              {ERROR}
            </p>
          )}

          {/* Submit */}
          <Button type="submit" className="w-full" disabled={LOADING}>
            {LOADING ? "Please wait..." : isLogin ? "Login" : "Sign up"}
          </Button>
        </form>

        {/* Divider */}
        <div className="my-4 flex items-center gap-3 text-xs text-muted-foreground">
          <div className="h-px flex-1 bg-border" />
          OR
          <div className="h-px flex-1 bg-border" />
        </div>

        {/* Switch mode */}
        <Button
          type="button"
          variant="outline"
          className="w-full"
          disabled={LOADING}
          onClick={() => {
            setMODE(isLogin ? "signup" : "login");
            setERROR("");
            setPASSWORD("");
            setPASSWORD_CONFIRMATION("");
          }}
        >
          {isLogin ? "Sign up" : "Login"}
        </Button>

        <p className="mt-3 text-center text-xs text-muted-foreground">
          {isLogin
            ? "if you don't have an account yet"
            : "if you already have an account"}
        </p>
      </div>
    </main>
  );
}