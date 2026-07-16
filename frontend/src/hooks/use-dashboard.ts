import { useQuery } from "@tanstack/react-query"
import { api } from "@/lib/api"
import { useAuthStore } from "@/lib/auth-store"
import type { Company } from "@/types"

type DashboardResponse = {
  user: { id: number; name: string; email: string }
  company: Company
  stats: { members_count: number }
}

export function useDashboard() {
  const currentCompany = useAuthStore((state) => state.currentCompany)

  return useQuery({
    queryKey: ["dashboard", currentCompany?.id],
    queryFn: async () => {
      const { data } = await api.get<DashboardResponse>("/dashboard")
      return data
    },
    enabled: !!currentCompany,
  })
}
