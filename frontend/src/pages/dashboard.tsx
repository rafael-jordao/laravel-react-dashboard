import { useAuthStore } from "@/lib/auth-store"
import { useDashboard } from "@/hooks/use-dashboard"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Can } from "@/components/can"

export function DashboardPage() {
  const currentCompany = useAuthStore((state) => state.currentCompany)
  const roles = useAuthStore((state) => state.roles)
  const permissions = useAuthStore((state) => state.permissions)
  const { data, isLoading, isError } = useDashboard()

  return (
    <div className="flex flex-col gap-6">
      <div>
        <h1 className="text-2xl font-semibold">Dashboard</h1>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Current company</CardTitle>
        </CardHeader>
        <CardContent className="flex flex-col gap-1 text-sm">
          <div>
            <span className="text-muted-foreground">Name: </span>
            {currentCompany?.name}
          </div>
          <div>
            <span className="text-muted-foreground">Slug: </span>
            {currentCompany?.slug}
          </div>
          <div>
            <span className="text-muted-foreground">Roles: </span>
            {roles.join(", ") || "none"}
          </div>
          <div>
            <span className="text-muted-foreground">Permissions: </span>
            {permissions.join(", ") || "none"}
          </div>
        </CardContent>
      </Card>

      <Can
        permission="dashboard.view"
        fallback={
          <Card>
            <CardContent className="py-6 text-sm text-muted-foreground">
              You do not have permission to see stats.
            </CardContent>
          </Card>
        }
      >
        <Card>
          <CardHeader>
            <CardTitle>Company stats</CardTitle>
          </CardHeader>
          <CardContent className="text-sm">
            {isLoading && "Loading..."}
            {isError && (
              <span className="text-destructive">Failed to load stats.</span>
            )}
            {data && (
              <div>
                <span className="text-muted-foreground">Members: </span>
                {data.stats.members_count}
              </div>
            )}
          </CardContent>
        </Card>
      </Can>
    </div>
  )
}
