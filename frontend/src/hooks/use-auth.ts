import { useMutation, useQueryClient } from "@tanstack/react-query"
import { api } from "@/lib/api"
import { useAuthStore } from "@/lib/auth-store"
import type { LoginResponse } from "@/types"

type LoginPayload = {
  email: string
  password: string
  company_id?: number
}

export function useLogin() {
  const setSession = useAuthStore((state) => state.setSession)

  return useMutation({
    mutationFn: async (payload: LoginPayload) => {
      const { data } = await api.post<LoginResponse>("/auth/login", payload)
      return data
    },
    onSuccess: (data) => {
      setSession(data)
    },
  })
}

export function useLogout() {
  const clear = useAuthStore((state) => state.clear)
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async () => {
      await api.post("/auth/logout")
    },
    onSettled: () => {
      clear()
      queryClient.clear()
    },
  })
}

export function useSwitchCompany() {
  const setSession = useAuthStore((state) => state.setSession)
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (companyId: number) => {
      const { data } = await api.post<LoginResponse>(
        `/auth/switch-company/${companyId}`,
      )
      return data
    },
    onSuccess: (data) => {
      setSession(data)
      queryClient.invalidateQueries()
    },
  })
}
