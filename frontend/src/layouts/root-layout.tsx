import { Outlet, useNavigate } from "react-router-dom"
import { useAuthStore } from "@/lib/auth-store"
import { useLogout, useSwitchCompany } from "@/hooks/use-auth"
import { Button } from "@/components/ui/button"

export function RootLayout() {
  const navigate = useNavigate()
  const user = useAuthStore((state) => state.user)
  const currentCompany = useAuthStore((state) => state.currentCompany)
  const companies = useAuthStore((state) => state.companies)
  const logout = useLogout()
  const switchCompany = useSwitchCompany()

  return (
    <div className="min-h-screen bg-muted">
      <header className="border-b bg-background">
        <div className="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">
          <div>
            <p className="text-sm font-medium">{currentCompany?.name}</p>
            <p className="text-xs text-muted-foreground">{user?.email}</p>
          </div>
          <div className="flex items-center gap-2">
            <select
              className="rounded-md border bg-background px-3 py-2 text-sm"
              value={currentCompany?.id ?? ""}
              disabled={switchCompany.isPending}
              onChange={(e) =>
                switchCompany.mutate(Number(e.target.value))
              }
            >
              {companies.map((c) => (
                <option key={c.id} value={c.id}>
                  {c.name}
                </option>
              ))}
            </select>
            <Button
              variant="outline"
              disabled={logout.isPending}
              onClick={() =>
                logout.mutate(undefined, {
                  onSettled: () => navigate("/login"),
                })
              }
            >
              Sign out
            </Button>
          </div>
        </div>
      </header>
      <main className="mx-auto max-w-5xl p-6">
        <Outlet />
      </main>
    </div>
  )
}
