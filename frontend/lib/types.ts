/**
 * Types for the medFinder API.
 *
 * Every shape here was read off the Laravel controllers and API resources at
 * commit 9aa6615 — not guessed. Where a controller returns a raw Eloquent
 * model rather than an API Resource, the model's casts and $appends decide
 * the shape, and that is noted on the type.
 */

/** The envelope every endpoint wraps its payload in. */
export type ApiResponse<T> = {
  success: boolean;
  message?: string;
  data: T;
};

/** Laravel's paginator, as serialised inside `data`. */
export type Paginated<T> = {
  current_page: number;
  data: T[];
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
};

/** A 422 from Laravel's validator. */
export type ValidationErrors = Record<string, string[]>;

export type Role = "customer" | "pharmacy_owner" | "admin";

/** From UserResource. The password hash can never appear here. */
export type User = {
  id: number;
  name: string;
  email: string;
  phone_number: string | null;
  avatar: string | null;
  role: Role;
};

/** From PharmacyResource. */
export type Pharmacy = {
  id: number;
  owner_id: number;
  name: string;
  address: string;
  city: string;
  area: string | null;
  phone_number: string | null;
  status: "approved" | "suspended";
  created_at: string;
};

/** The inventory row attached to a pharmacy on a medicine listing. */
export type InventoryPivot = {
  id: number;
  stock_quantity: number;
  last_updated_at: string | null;
  /** Appended by the PharmacyMedicine model, never computed here. */
  is_outdated: boolean;
};

/** A pharmacy as it appears nested under a medicine, carrying its stock. */
export type PharmacyWithStock = Pick<
  Pharmacy,
  "id" | "name" | "city" | "area"
> & {
  address?: string;
  phone_number?: string;
  pivot: InventoryPivot;
};

/** Raw Medicine model. The listing eager-loads approved pharmacies only. */
export type Medicine = {
  id: number;
  name: string;
  description: string | null;
  category: string | null;
  manufacturer: string | null;
  dosage: string | null;
  pharmacies?: PharmacyWithStock[];
};

export type InquiryStatus =
  "pending" | "confirmed_available" | "out_of_stock" | "unable_to_confirm";

/**
 * Raw StockInquiry model with the pharmacy and medicine relations the
 * controller loads. Response fields are only ever written by the pharmacy.
 */
export type StockInquiry = {
  id: number;
  user_id: number;
  pharmacy_id: number;
  medicine_id: number;
  status: InquiryStatus;
  response_message: string | null;
  responded_by: number | null;
  responded_at: string | null;
  created_at: string;
  pharmacy?: Pick<Pharmacy, "id" | "name" | "city" | "area">;
  medicine?: Pick<Medicine, "id" | "name" | "category" | "dosage">;
};

export type RegistrationRequestStatus = "pending" | "approved" | "rejected";

/**
 * From PharmacyRegistrationRequestResource. `license_document_url` is present
 * for admins only — the resource omits it entirely for the applicant.
 */
export type PharmacyRegistrationRequest = {
  id: number;
  user_id: number;
  pharmacy_name: string;
  address: string;
  city: string;
  area: string | null;
  phone_number: string | null;
  status: RegistrationRequestStatus;
  rejection_reason: string | null;
  reviewed_by: number | null;
  reviewed_at: string | null;
  pharmacy_id: number | null;
  created_at: string;
  license_document_url?: string;
  applicant?: User;
  pharmacy?: Pharmacy;
};

/** A row from GET /api/pharmacy/inventory — assembled by the controller. */
export type InventoryRow = {
  pharmacy_id: number;
  pharmacy_name: string;
  medicine_id: number;
  medicine: Pick<Medicine, "id" | "name" | "category">;
  stock_quantity: number;
  last_updated_at: string | null;
  is_outdated: boolean;
};

/** GET /api/dashboard. `statistics` and `users` are admin-only. */
export type DashboardData = {
  user: User;
  statistics?: {
    total_users: number;
    customers: number;
    pharmacy_owners: number;
    admins: number;
  };
  users?: Array<Pick<User, "id" | "name" | "email" | "phone_number" | "role">>;
};

export type LoginData = {
  user: User;
  token: string;
};
