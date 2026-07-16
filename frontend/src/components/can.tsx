import type { ReactNode } from "react"
import { useAuthStore } from "@/lib/auth-store"

type CanProps = {
  permission?: string
  role?: string
  children: ReactNode
  fallback?: ReactNode
}

export function Can({ permission, role, children, fallback = null }: CanProps) {
  const hasPermission = useAuthStore((state) => state.hasPermission)
  const hasRole = useAuthStore((state) => state.hasRole)

  const allowed =
    (permission ? hasPermission(permission) : true) &&
    (role ? hasRole(role) : true)

  return allowed ? <>{children}</> : <>{fallback}</>
}
