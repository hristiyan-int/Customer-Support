import * as React from "react"
import { cva, type VariantProps } from "class-variance-authority"

import { cn } from "@/lib/utils"

const badgeVariants = cva(
  "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2",
  {
    variants: {
      variant: {
        default:
          "border-transparent bg-primary text-primary-foreground",
        secondary:
          "border-transparent bg-secondary text-secondary-foreground",
        destructive:
          "border-transparent bg-destructive text-destructive-foreground",
        outline: "text-foreground",
        success:
          "border-transparent bg-emerald-500 text-white",
        warning:
          "border-transparent bg-amber-500 text-white",
        // Priority variants - solid mid-tone colors (work on both themes)
        "priority-low":
          "border-transparent bg-emerald-500 text-white",
        "priority-medium":
          "border-transparent bg-amber-500 text-white",
        "priority-high":
          "border-transparent bg-orange-500 text-white",
        "priority-urgent":
          "border-transparent bg-rose-500 text-white",
        // Status variants - solid mid-tone colors (work on both themes)
        "status-open":
          "border-transparent bg-sky-500 text-white",
        "status-pending":
          "border-transparent bg-amber-400 text-white",
        "status-in-progress":
          "border-transparent bg-violet-500 text-white",
        "status-resolved":
          "border-transparent bg-teal-500 text-white",
        "status-closed":
          "border-transparent bg-slate-400 text-white",
        "status-new":
          "border-transparent bg-indigo-500 text-white",
        "status-cancelled":
          "border-transparent bg-pink-500 text-white",
        // Role variants - solid mid-tone colors (work on both themes)
        "role-admin":
          "border-transparent bg-purple-500 text-white",
        "role-agent":
          "border-transparent bg-cyan-500 text-white",
        "role-supervisor":
          "border-transparent bg-fuchsia-500 text-white",
      },
    },
    defaultVariants: {
      variant: "default",
    },
  }
)

export interface BadgeProps
  extends React.HTMLAttributes<HTMLDivElement>,
    VariantProps<typeof badgeVariants> {}

function Badge({ className, variant, ...props }: BadgeProps) {
  return (
    <div className={cn(badgeVariants({ variant }), className)} {...props} />
  )
}

export { Badge, badgeVariants }