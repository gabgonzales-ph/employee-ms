"use client"; // needed because this component uses useState

import { useState } from "react";
import { Eye, EyeOff, Lock } from "lucide-react";
import { Input } from "@/components/ui/input";

// Accept everything a normal <input> accepts, so the parent can pass name, placeholder, autoComplete
// Structure: type PasswordInputProps = React.ComponentProps<"input">;

type PasswordInputProps = React.ComponentProps<"input">;

export function PasswordInput(props: PasswordInputProps) {
  // Remember whether the password is currently visible (starts hidden)
  // Structure: const [VISIBLE, setVISIBLE] = useState(false);

  const [VISIBLE, setVISIBLE] = useState(false);

  return (
    // Wrapper is relative so the icons can sit inside the input
    // Structure: <div className="relative"> ... </div>
    <div className="relative"> 
        <Lock className="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
        <Input {...props} type={VISIBLE ? "text" : "password"} className="pl-9 pr-10" />
        <button type="button" aria-label={VISIBLE ? "Hide password" : "Show password"} onClick={() => setVISIBLE(!VISIBLE)} className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground">
            {VISIBLE ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
        </button>
    </div>
    

    // Lock icon on the left, vertically centered
    // Structure: <Lock className="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />



    // The input: spread props FIRST, then set type (text when VISIBLE, otherwise password)
    // and padding so text clears both icons
    // Structure: <Input {...props} type={VISIBLE ? "text" : "password"} className="pl-9 pr-10" />

    // Eye button on the right. type="button" so it never submits the form; aria-label changes with state;
    // onClick flips VISIBLE; show EyeOff while visible, Eye while hidden
    // Structure: <button type="button" aria-label={VISIBLE ? "Hide password" : "Show password"} onClick={() => setVISIBLE(!VISIBLE)} className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground">{VISIBLE ? <EyeOff className="size-4" /> : <Eye className="size-4" />}</button>
  );
}