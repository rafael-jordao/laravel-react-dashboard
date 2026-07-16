export type User = {
  id: number
  name: string
  email: string
}

export type Company = {
  id: number
  name: string
  slug: string
}

export type LoginResponse = {
  access_token: string
  token_type: string
  expires_in: number
  user: User
  current_company: Company
  companies: Company[]
  roles: string[]
  permissions: string[]
}

export type MeResponse = {
  user: User
  current_company: Company
  companies: Company[]
  roles: string[]
  permissions: string[]
}
