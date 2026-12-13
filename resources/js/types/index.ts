export type Tone = 'success' | 'danger' | 'warning' | 'info' | 'neutral';
export type Severity = 'high' | 'medium' | 'low';
export type FindingStatus = 'open' | 'ack' | 'fixed' | 'false_positive';
export type ScanStatus = 'pending' | 'running' | 'completed' | 'failed' | 'cancelled';
export type TaskStatus = 'pending' | 'queued' | 'running' | 'completed' | 'failed' | 'skipped';
export type ProfileValue = 'quick' | 'standard' | 'deep' | 'pentest';

export interface SharedProps {
    app: { name: string; version: string; repository: string };
    auth: {
        user: { id: string; name: string; email: string; initials: string; two_factor: boolean } | null;
    };
    nav: {
        unverified_targets: number;
        running_scans: number;
        open_high: number;
        missing_scanners: number;
        unread_notifications: number;
    } | null;
    errors: Record<string, string>;
    [key: string]: unknown;
}

export interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

export interface Paginated<T> {
    data: T[];
    meta: PaginationMeta;
}

export interface Counts {
    high: number;
    medium: number;
    low: number;
}

export interface Option {
    id: string;
    name: string;
}

export interface Target {
    id: string;
    value: string;
    verified: boolean;
    verified_at: string | null;
    status: 'active' | 'paused' | 'archived';
    authorization_note: string | null;
    repositories_count: number;
    open: Counts | null;
    scanned: boolean;
    last_scan: { id: string; status: ScanStatus; created_at: string } | null;
    created_at: string;
}

export interface Repository {
    id: string;
    full_name: string;
    description: string | null;
    language: string | null;
    is_private: boolean;
    default_branch: string;
    html_url: string;
    status: 'active' | 'paused';
    credential: { id: string; name: string; hint: string | null } | null;
    last_scanned_at: string | null;
    last_commit_sha: string | null;
    targets_count: number;
    open: Counts | null;
    scanned: boolean;
    last_scan: { id: string; status: ScanStatus; created_at: string } | null;
}

/** The MCP server of one repository or target (its MCP tab). */
export interface Mcp {
    kind: 'repository' | 'target';
    id: string;
    name: string;
    endpoint: string;
    workspace_endpoint: string;
    linked: string[];
    scans: boolean;
    tokens: { id: number; name: string; last_used_at: string | null }[];
}

export interface ScanTask {
    id: string;
    type: string;
    label: string;
    tool: string;
    description: string;
    icon: string;
    status: TaskStatus;
    error_message: string | null;
    findings_count: number | null;
    scheduled_at: string | null;
    started_at: string | null;
    finished_at: string | null;
}

export interface Scan {
    id: string;
    kind: 'target' | 'repository';
    subject: { id: string | null; name: string };
    status: ScanStatus;
    profile: ProfileValue;
    profile_label: string;
    progress: number;
    finished_tasks: number;
    total_tasks: number;
    summary: Counts;
    active: boolean;
    can_cancel: boolean;
    can_rerun: boolean;
    duration: string | null;
    error_message: string | null;
    commit_sha: string | null;
    requester: string | null;
    penetration_test_id: string | null;
    created_at: string;
    started_at: string | null;
    finished_at: string | null;
    tasks?: ScanTask[];
    waiting_for_worker?: boolean;
}

export interface Finding {
    id: string;
    severity: Severity;
    title: string;
    description: string | null;
    status: FindingStatus;
    source: string;
    category: string | null;
    category_label: string;
    cve: string | null;
    reachability: 'reachable' | 'unreachable' | 'unknown' | null;
    is_issue: boolean;
    subject: { kind: 'target' | 'repository'; id: string | null; name: string };
    false_positive_note: string | null;
    published: boolean;
    created_at: string;
    updated_at: string;
}

export interface FindingDetail extends Finding {
    confidence: number | null;
    noise_filtered: boolean;
    evidence: string | null;
    curl_command: string | null;
    scan: { kind: 'target' | 'repository'; id: string } | null;
    public_url: string | null;
    false_positive_noted_at: string | null;
    false_positive_noted_by: string | null;
    markdown: string;
    prompt: string;
}

export interface FindingFilters {
    status: FindingStatus | 'all';
    severity: Severity[];
    source: string[];
    target: string | null;
    repository: string | null;
    reachability: 'reachable' | 'unreachable' | 'unknown' | null;
    passed: 'hide' | 'show' | 'only';
    q: string;
    sort: string;
    per_page?: number;
}

export type StatusCounts = Record<FindingStatus | 'all', number>;

export interface Profile {
    value: ProfileValue;
    label: string;
    description: string;
    repository_description: string;
}

export interface Pentest {
    id: string;
    label: string;
    target: { id: string; value: string } | null;
    technology: string | null;
    technology_label: string | null;
    authorization: string;
    standing: boolean;
    ready: boolean;
    last_scan: Scan | null;
    updated_at: string;
    created_at: string;
}

export interface PentestDetail extends Pentest {
    technology_notes: string | null;
    swagger_url: string | null;
    login_urls: string[];
    extra_urls: string[];
    ports: number[];
    notes: string | null;
    authentication_notes: string | null;
    out_of_scope: string | null;
    test_username: string | null;
    has_test_password: boolean;
    authorization_token: string | null;
    authorization_checkable: boolean;
    repositories: { id: string; full_name: string }[];
}

export interface Credential {
    id: string;
    name: string;
    hint: string | null;
    status: 'valid' | 'invalid' | 'unknown';
    login: string | null;
    scopes: string[];
    last_validated_at: string | null;
    repositories_count: number;
    created_at: string;
}

export interface AppNotification {
    id: string;
    title: string;
    body: string | null;
    tone: Tone;
    url: string | null;
    action: string | null;
    read: boolean;
    created_at: string;
}

export interface ScanSubjects {
    targets: (Option & { linked: boolean })[];
    repositories: (Option & { linked: boolean })[];
}

export interface Toast {
    type: 'success' | 'error' | 'warning' | 'info';
    title: string;
    body?: string;
}
