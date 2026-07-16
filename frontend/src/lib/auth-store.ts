import { create } from "zustand"
import { persist } from "zustand/middleware"
import type { Company, LoginResponse, User } from "@/types"

type AuthState = {
  accessToken: string | null
  user: User | null
  currentCompany: Company | null
  companies: Company[]
  roles: string[]
  permissions: string[]
}

type AuthActions = {
  setSession: (payload: LoginResponse) => void
  updateToken: (token: string) => void
  clear: () => void
  hasPermission: (permission: string) => boolean
  hasRole: (role: string) => boolean
}

const initialState: AuthState = {
  accessToken: null,
  user: null,
  currentCompany: null,
  companies: [],
  roles: [],
  permissions: [],
}

export const useAuthStore = create<AuthState & AuthActions>()(
  persist(
    (set, get) => ({
      ...initialState,
      setSession: (payload) =>
        set({
          accessToken: payload.access_token,
          user: payload.user,
          currentCompany: payload.current_company,
          companies: payload.companies,
          roles: payload.roles,
          permissions: payload.permissions,
        }),
      updateToken: (token) => set({ accessToken: token }),
      clear: () => set(initialState),
      hasPermission: (permission) => get().permissions.includes(permission),
      hasRole: (role) => get().roles.includes(role),
    }),
    { name: "auth" },
  ),
)
