import {api} from "./client";
import {AccountFeature, GenericDataResponse, GenericPaginatedResponse, IdParam, User} from "../types";

export interface AdminUser extends User {
    accounts?: AccountWithRole[];
    created_at?: string;
}

export interface AccountWithRole {
    id: IdParam;
    name: string;
    role: string;
}

export interface AdminAccountUser {
    id: IdParam;
    first_name: string;
    last_name: string;
    email: string;
    role: string;
}

export interface AccountMessagingTier {
    id: number;
    name: string;
    max_messages_per_24h: number;
    max_recipients_per_message: number;
    links_allowed: boolean;
}

export interface AdminAccount {
    id: IdParam;
    name: string;
    email: string;
    timezone?: string;
    currency_code?: string;
    created_at: string;
    events_count: number;
    users_count: number;
    suspended_at?: string | null;
    users: AdminAccountUser[];
    messaging_tier?: {
        id: number;
        name: string;
    };
}

export type RegistrationInviteStatus = 'PENDING' | 'USED' | 'EXPIRED' | 'REVOKED';

export interface RegistrationInvite {
    id: number;
    email: string | null;
    label: string | null;
    expires_at: string | null;
    used_at: string | null;
    revoked_at: string | null;
    used_by_account_id: number | null;
    created_at: string;
    status: RegistrationInviteStatus;
}

/**
 * Le lien complet n'est renvoye qu'a la creation: seul son hash est conserve.
 */
export interface CreatedRegistrationInvite extends RegistrationInvite {
    registration_url: string;
}

export interface CreateRegistrationInviteData {
    email?: string | null;
    label?: string | null;
    expires_in_days?: number | null;
}

export interface AccountConfiguration {
    id: number;
    name: string;
    is_system_default: boolean;
    application_fees: {
        fixed: number;
        percentage: number;
        currency: string;
    };
    bypass_application_fees: boolean;
}

export interface CreateConfigurationData {
    name: string;
    application_fees: {
        fixed: number;
        percentage: number;
        currency: string;
    };
    bypass_application_fees?: boolean;
}

export interface UpdateConfigurationData {
    name: string;
    application_fees: {
        fixed: number;
        percentage: number;
        currency: string;
    };
    bypass_application_fees?: boolean;
}

export interface AssignConfigurationData {
    configuration_id: number;
}

export interface AccountVatSetting {
    id: number;
    account_id: number;
    vat_registered: boolean;
    vat_number: string | null;
    vat_validated: boolean;
    vat_validation_date: string | null;
    business_name: string | null;
    business_address: string | null;
    vat_country_code: string | null;
    created_at: string;
    updated_at: string;
}

export interface AdminAccountDetail extends AdminAccount {
    configuration?: AccountConfiguration;
    vat_setting?: AccountVatSetting;
    messaging_tier?: AccountMessagingTier;
    platform_payments_allowed: boolean;
    donation_receipts_allowed: boolean;
    day_licence_allowed: boolean;
    // The features still in trial a superadmin opened to this account.
    features: AccountFeature[];
    // True on dev: every account has every feature, whatever its list.
    features_for_all_accounts: boolean;
}

export interface UpdateAccountTrustSettingsRequest {
    platform_payments_allowed?: boolean;
    donation_receipts_allowed?: boolean;
    day_licence_allowed?: boolean;
    features?: AccountFeature[];
    suspended?: boolean;
}


export interface UpdateAccountVatSettingsData {
    vat_registered: boolean;
    vat_number?: string | null;
    business_name?: string | null;
    business_address?: string | null;
    vat_country_code?: string | null;
}

export interface AdminStats {
    total_users: number;
    total_accounts: number;
    total_live_events: number;
    total_tickets_sold: number;
}

export interface PopularEvent {
    id: IdParam;
    title: string;
    start_date: string;
    end_date: string | null;
    status: string;
    currency: string;
    organizer_name: string | null;
    account_name: string | null;
    products_sold: number;
    sales_total_gross: number;
    orders_created: number;
}

export interface MostViewedEvent {
    id: IdParam;
    title: string;
    start_date: string;
    end_date: string | null;
    status: string;
    organizer_name: string | null;
    account_name: string | null;
    total_views: number;
}

export interface TopOrganizer {
    id: IdParam;
    name: string;
    account_name: string | null;
    events_count: number;
    total_products_sold: number;
}

export interface RecentAccount {
    id: IdParam;
    name: string;
    email: string;
    created_at: string;
    stripe_connect_setup_complete: boolean;
    account_verified_at: string | null;
    events_count: number;
    users_count: number;
}

export interface AdminDashboardData {
    popular_events: PopularEvent[];
    most_viewed_events: MostViewedEvent[];
    top_organizers: TopOrganizer[];
    recent_accounts: RecentAccount[];
    recent_revenue: number;
    recent_orders_count: number;
    recent_orders_total: number;
    recent_signups_count: number;
}

export interface AssistantUsageTotals {
    turns: number;
    accounts: number;
    users: number;
    input_tokens: number;
    cache_creation_input_tokens: number;
    cache_read_input_tokens: number;
    output_tokens: number;
    cost_usd: number;
    cost_per_turn: number;
    monthly_rate: number;
}

export interface AssistantUsageDay {
    day: string;
    turns: number;
    accounts: number;
    cost_usd: number;
}

export interface AssistantUsageByAccount {
    account_id: number;
    account_name: string;
    account_email: string;
    organizers: string | null;
    turns: number;
    users: number;
    active_days: number;
    busiest_day_turns: number;
    input_tokens: number;
    cache_creation_input_tokens: number;
    cache_read_input_tokens: number;
    output_tokens: number;
    cost_usd: number;
    cost_per_turn: number;
    share: number;
    monthly_rate: number;
    first_used_at: string;
    last_used_at: string;
    // Spent since Monday midnight, Quebec time.
    week_cost_usd: number;
}

export interface AssistantUsageByUser {
    user_id: number | null;
    first_name: string | null;
    last_name: string | null;
    email: string | null;
    account_id: number;
    account_name: string;
    turns: number;
    active_days: number;
    output_tokens: number;
    cost_usd: number;
    cost_per_turn: number;
    last_used_at: string;
}

export interface AssistantModelOption {
    id: string;
    label: string;
    // US dollars per million tokens.
    input: number;
    output: number;
    cache_read: number;
}

export interface AssistantUsage {
    days: number | null;
    since: string;
    model: string;
    default_model: string;
    models: AssistantModelOption[];
    daily_limit: number;
    // US dollars per account per week; 0: no cap.
    weekly_budget: number;
    default_weekly_budget: number;
    totals: AssistantUsageTotals;
    daily: AssistantUsageDay[];
    accounts: AssistantUsageByAccount[];
    users: AssistantUsageByUser[];
}

export interface PlatformRevenueByCurrency {
    currency: string;
    contributions: number;
    contributions_orders: number;
    commissions: number;
    total: number;
}

export interface PlatformRevenueByMonth {
    month: string;
    contributions: number;
    contributions_orders: number;
    commissions: number;
    total: number;
}

export interface PlatformTopContributor {
    email: string;
    first_name: string | null;
    last_name: string | null;
    currency: string;
    amount: number;
    orders_count: number;
    last_contribution_at: string;
}

export interface PlatformRevenueBreakdownRow {
    organizer_id: number;
    organizer_name: string;
    currency: string;
    paid_orders: number;
    contributions_orders: number;
    contributions: number;
    commissions: number;
    total: number;
    participation_rate: number;
    share: number;
    average_contribution: number;
}

export interface PlatformRevenueByOrganizer extends PlatformRevenueBreakdownRow {
    events_count: number;
}

export interface PlatformRevenueByEvent extends PlatformRevenueBreakdownRow {
    event_id: number;
    event_title: string;
}

export interface PlatformRevenue {
    days: number;
    contributions_total: number;
    commissions_total: number;
    total: number;
    contributions_orders: number;
    recent_contributions_total: number;
    recent_commissions_total: number;
    recent_total: number;
    recent_contributions_orders: number;
    by_currency: PlatformRevenueByCurrency[];
    monthly: PlatformRevenueByMonth[];
    top_contributors: PlatformTopContributor[];
    breakdown_days: number | null;
    by_organizer: PlatformRevenueByOrganizer[];
    by_event: PlatformRevenueByEvent[];
}

export interface GetPlatformRevenueParams {
    days?: number;
    months?: number;
    topContributors?: number;
    breakdownDays?: number;
}

export interface GetAdminDashboardParams {
    days?: number;
    limit?: number;
}

export interface StartImpersonationRequest {
    account_id: IdParam;
}

export interface StartImpersonationResponse {
    message: string;
    redirect_url: string;
    token: string;
}

export interface StopImpersonationResponse {
    message: string;
    redirect_url: string;
    token: string;
}

export interface GetAllUsersParams {
    page?: number;
    per_page?: number;
    search?: string;
}

export interface GetAllAccountsParams {
    page?: number;
    per_page?: number;
    search?: string;
}

export interface GetAllEventsParams {
    page?: number;
    per_page?: number;
    search?: string;
    sort_by?: string;
    sort_direction?: 'asc' | 'desc';
}

export interface GetAllOrdersParams {
    page?: number;
    per_page?: number;
    search?: string;
    sort_by?: string;
    sort_direction?: 'asc' | 'desc';
}

export interface AdminEventStatistics {
    total_gross_sales: number;
    products_sold: number;
    attendees_registered: number;
    orders_created: number;
    orders_cancelled: number;
}

export interface AdminEvent {
    id: IdParam;
    title: string;
    start_date: string;
    end_date: string | null;
    status: string;
    organizer_name: string;
    organizer_id: IdParam;
    account_name: string;
    account_id: IdParam;
    user_id: IdParam;
    attendees_count: number;
    slug: string;
    statistics: AdminEventStatistics | null;
}

export interface AdminOrder {
    id: number;
    short_id: string;
    public_id: string;
    first_name: string;
    last_name: string;
    email: string;
    total_gross: number;
    total_tax: number;
    total_fee: number;
    currency: string;
    status: string;
    payment_status: string;
    created_at: string;
    account_id: number;
    account_name: string;
    event_id: number;
    event_title: string;
}

export interface UtmAttributionStats {
    attribution_value: string;
    total_accounts: number;
    total_events: number;
    live_events: number;
    stripe_connected: number;
    verified_accounts: number;
    total_revenue: number;
    total_orders: number;
}

export interface UtmAttributionSummary {
    paid_accounts: number;
    organic_accounts: number;
    referral_accounts: number;
    attributed_accounts: number;
    unattributed_accounts: number;
    total_accounts: number;
}

export interface GetUtmAttributionStatsParams {
    group_by?: 'source' | 'campaign' | 'medium' | 'source_type';
    date_from?: string;
    date_to?: string;
    page?: number;
    per_page?: number;
}

export interface AdminFailedJob {
    id: IdParam;
    uuid: string;
    connection: string;
    queue: string;
    job_name: string;
    job_name_full: string;
    payload: string;
    exception_summary: string;
    exception: string;
    failed_at: string;
}

export interface GetAllFailedJobsParams {
    page?: number;
    per_page?: number;
    search?: string;
    queue?: string;
}

export interface AdminMessage {
    id: IdParam;
    event_id: IdParam;
    event_title: string;
    account_name: string;
    subject: string;
    message: string;
    type: string;
    status: string;
    recipients_count: number;
    sent_by: string;
    sent_at: string | null;
    created_at: string;
    eligibility_failures?: string[];
}

export interface GetAllAdminMessagesParams {
    page?: number;
    per_page?: number;
    search?: string;
    status?: string;
    type?: string;
    sort_by?: string;
    sort_direction?: 'asc' | 'desc';
}

export interface LaravelPaginatedData<T> {
    current_page: number;
    data: T[];
    first_page_url: string;
    from: number | null;
    last_page: number;
    last_page_url: string;
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number | null;
    total: number;
}

export interface UtmAttributionStatsResponse {
    data: LaravelPaginatedData<UtmAttributionStats>;
    summary: UtmAttributionSummary;
}

export const adminClient = {
    getStats: async () => {
        const response = await api.get<AdminStats>('admin/stats');
        return response.data;
    },

    getDashboardData: async (params: GetAdminDashboardParams = {}) => {
        const response = await api.get<AdminDashboardData>('admin/dashboard', {
            params: {
                days: params.days || 14,
                limit: params.limit || 10,
            }
        });
        return response.data;
    },

    // days: 0 = since the first call.
    getAssistantUsage: async (days: number) => {
        const response = await api.get<AssistantUsage>('admin/assistant-usage', {params: {days}});
        return response.data;
    },

    // null: back to the server's configuration.
    updateAssistantBudget: async (budget: number | null) => {
        const response = await api.put<{ weekly_budget: number }>('admin/assistant-budget', {budget});
        return response.data;
    },
    updateAssistantModel: async (model: string | null) => {
        const response = await api.put<{ model: string }>('admin/assistant-model', {model});
        return response.data;
    },

    getPlatformRevenue: async (params: GetPlatformRevenueParams = {}) => {
        const response = await api.get<PlatformRevenue>('admin/platform-revenue', {
            params: {
                days: params.days || 30,
                months: params.months || 12,
                top_contributors: params.topContributors || 10,
                breakdown_days: params.breakdownDays || 0,
            }
        });
        return response.data;
    },

    getAllUsers: async (params: GetAllUsersParams = {}) => {
        const response = await api.get<GenericPaginatedResponse<AdminUser>>('admin/users', {
            params: {
                page: params.page || 1,
                per_page: params.per_page || 20,
                search: params.search || undefined,
            }
        });
        return response.data;
    },

    getAllAccounts: async (params: GetAllAccountsParams = {}) => {
        const response = await api.get<GenericPaginatedResponse<AdminAccount>>('admin/accounts', {
            params: {
                page: params.page || 1,
                per_page: params.per_page || 20,
                search: params.search || undefined,
            }
        });
        return response.data;
    },

    getUpcomingEvents: async (perPage: number = 10) => {
        const response = await api.get<GenericPaginatedResponse<any>>('admin/events/upcoming', {
            params: {
                per_page: perPage,
            }
        });
        return response.data;
    },

    getAllEvents: async (params: GetAllEventsParams = {}) => {
        const response = await api.get<GenericPaginatedResponse<AdminEvent>>('admin/events', {
            params: {
                page: params.page || 1,
                per_page: params.per_page || 20,
                search: params.search || undefined,
                sort_by: params.sort_by || 'start_date',
                sort_direction: params.sort_direction || 'desc',
            }
        });
        return response.data;
    },

    getAllOrders: async (params: GetAllOrdersParams = {}) => {
        const response = await api.get<GenericPaginatedResponse<AdminOrder>>('admin/orders', {
            params: {
                page: params.page || 1,
                per_page: params.per_page || 20,
                search: params.search || undefined,
                sort_by: params.sort_by || 'created_at',
                sort_direction: params.sort_direction || 'desc',
            }
        });
        return response.data;
    },

    startImpersonation: async (userId: IdParam, accountId: IdParam) => {
        const response = await api.post<StartImpersonationResponse>(
            `admin/impersonate/${userId}`,
            { account_id: accountId }
        );
        return response.data;
    },

    stopImpersonation: async () => {
        const response = await api.post<StopImpersonationResponse>(
            'admin/stop-impersonation'
        );
        return response.data;
    },

    getAccount: async (accountId: IdParam) => {
        const response = await api.get<GenericDataResponse<AdminAccountDetail>>(
            `admin/accounts/${accountId}`
        );
        return response.data;
    },

    assignConfiguration: async (accountId: IdParam, data: AssignConfigurationData) => {
        const response = await api.put(
            `admin/accounts/${accountId}/configuration`,
            data
        );
        return response.data;
    },

    getRegistrationInvites: async () => {
        const response = await api.get<GenericDataResponse<RegistrationInvite[]>>(
            'admin/registration-invites'
        );
        return response.data;
    },

    createRegistrationInvite: async (data: CreateRegistrationInviteData) => {
        const response = await api.post<GenericDataResponse<CreatedRegistrationInvite>>(
            'admin/registration-invites',
            data
        );
        return response.data;
    },

    revokeRegistrationInvite: async (inviteId: IdParam) => {
        const response = await api.delete(`admin/registration-invites/${inviteId}`);
        return response.data;
    },

    getAllConfigurations: async () => {
        const response = await api.get<GenericDataResponse<AccountConfiguration[]>>(
            'admin/configurations'
        );
        return response.data;
    },

    createConfiguration: async (data: CreateConfigurationData) => {
        const response = await api.post<GenericDataResponse<AccountConfiguration>>(
            'admin/configurations',
            data
        );
        return response.data;
    },

    updateConfiguration: async (configurationId: IdParam, data: UpdateConfigurationData) => {
        const response = await api.put<GenericDataResponse<AccountConfiguration>>(
            `admin/configurations/${configurationId}`,
            data
        );
        return response.data;
    },

    deleteConfiguration: async (configurationId: IdParam) => {
        const response = await api.delete(`admin/configurations/${configurationId}`);
        return response.data;
    },

    updateAccountVatSettings: async (accountId: IdParam, data: UpdateAccountVatSettingsData) => {
        const response = await api.put<GenericDataResponse<AccountVatSetting>>(
            `admin/accounts/${accountId}/vat-settings`,
            data
        );
        return response.data;
    },

    getUtmAttributionStats: async (params: GetUtmAttributionStatsParams = {}) => {
        const response = await api.get<UtmAttributionStatsResponse>(
            'admin/attribution/stats',
            { params }
        );
        return response.data;
    },

    getAllFailedJobs: async (params: GetAllFailedJobsParams = {}) => {
        const response = await api.get<GenericPaginatedResponse<AdminFailedJob>>('admin/failed-jobs', {
            params: {
                page: params.page || 1,
                per_page: params.per_page || 20,
                search: params.search || undefined,
                queue: params.queue || undefined,
            }
        });
        return response.data;
    },

    deleteFailedJob: async (jobId: IdParam) => {
        const response = await api.delete(`admin/failed-jobs/${jobId}`);
        return response.data;
    },

    deleteAllFailedJobs: async () => {
        const response = await api.delete('admin/failed-jobs');
        return response.data;
    },

    retryFailedJob: async (jobId: IdParam) => {
        const response = await api.post(`admin/failed-jobs/${jobId}/retry`);
        return response.data;
    },

    retryAllFailedJobs: async () => {
        const response = await api.post('admin/failed-jobs/retry-all');
        return response.data;
    },

    getAllAdminMessages: async (params: GetAllAdminMessagesParams = {}) => {
        const response = await api.get<GenericPaginatedResponse<AdminMessage>>('admin/messages', {
            params: {
                page: params.page || 1,
                per_page: params.per_page || 20,
                search: params.search || undefined,
                status: params.status || undefined,
                type: params.type || undefined,
                sort_by: params.sort_by || 'created_at',
                sort_direction: params.sort_direction || 'desc',
            }
        });
        return response.data;
    },

    approveMessage: async (messageId: IdParam) => {
        const response = await api.post(`admin/messages/${messageId}/approve`);
        return response.data;
    },

    updateAccountMessagingTier: async (accountId: IdParam, tierId: number) => {
        const response = await api.put(`admin/accounts/${accountId}/messaging-tier`, {
            messaging_tier_id: tierId
        });
        return response.data;
    },

    updateAccountTrustSettings: async (accountId: IdParam, settings: UpdateAccountTrustSettingsRequest) => {
        const response = await api.put(`admin/accounts/${accountId}/trust-settings`, settings);
        return response.data;
    },

    getMessagingTiers: async (): Promise<GenericDataResponse<AccountMessagingTier[]>> => {
        const response = await api.get<GenericDataResponse<AccountMessagingTier[]>>('admin/messaging-tiers');
        return response.data;
    },
};
