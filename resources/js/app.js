import './bootstrap';
import { getStoredUser } from './api/client';
import {
    Activity,
    ArrowDownRight,
    ArrowLeft,
    ArrowRight,
    ArrowUpRight,
    BriefcaseBusiness,
    Building2,
    CalendarDays,
    CalendarRange,
    Check,
    ChartNoAxesCombined,
    ChevronDown,
    ChevronRight,
    CircleAlert,
    Compass,
    CreditCard,
    Database,
    Download,
    Ellipsis,
    Eye,
    EyeOff,
    FolderOpen,
    Globe2,
    LayoutDashboard,
    List,
    LockKeyhole,
    LogOut,
    Map,
    MapPin,
    Menu,
    MoveUpRight,
    RotateCw,
    Route,
    ShieldCheck,
    Settings,
    Tags,
    Sparkles,
    TicketCheck,
    UserRound,
    Users,
    WalletCards,
    WifiOff,
    X,
    createIcons,
} from 'lucide';

createIcons({
    icons: {
        Activity,
        ArrowDownRight,
        ArrowLeft,
        ArrowRight,
        ArrowUpRight,
        BriefcaseBusiness,
        Building2,
        CalendarDays,
        CalendarRange,
        Check,
        ChartNoAxesCombined,
        ChevronDown,
        ChevronRight,
        CircleAlert,
        Compass,
        CreditCard,
        Database,
        Download,
        Ellipsis,
        Eye,
        EyeOff,
        FolderOpen,
        Globe2,
        LayoutDashboard,
        List,
        LockKeyhole,
        LogOut,
        Map,
        MapPin,
        Menu,
        MoveUpRight,
        RotateCw,
        Route,
        ShieldCheck,
        Settings,
        Tags,
        Sparkles,
        TicketCheck,
        UserRound,
        Users,
        WalletCards,
        WifiOff,
        X,
    },
    attrs: { 'stroke-width': 1.75 },
});

const page = document.body.dataset.page;

if (document.querySelector('[data-dashboard-app]')) {
    const role = getStoredUser()?.role;
    const isSystemAdmin = role === 'system_admin';
    const canManageContent = ['system_admin', 'content_admin'].includes(role);
    document.querySelectorAll('[data-system-admin-only], [data-system-admin-group]').forEach((element) => {
        element.hidden = !isSystemAdmin;
    });
    document.querySelectorAll('[data-content-admin-only]').forEach((element) => {
        element.hidden = !canManageContent;
    });
}

if (page === 'home') {
    import('./pages/home').then(({ initHome }) => initHome());
}

if (page === 'login') {
    import('./pages/login').then(({ initLogin }) => initLogin());
}

if (page === 'register') {
    import('./pages/register').then(({ initRegister }) => initRegister());
}

if (page === 'admin-dashboard') {
    import('./pages/admin-dashboard').then(({ initAdminDashboard }) => initAdminDashboard());
}

if (page === 'admin-governorates') {
    import('./pages/admin/governorates').then(({ initGovernorates }) => initGovernorates());
}

if (page === 'admin-categories') {
    import('./pages/admin/categories').then(({ initCategories }) => initCategories());
}

if (page === 'admin-platform-settings') {
    import('./pages/admin/platform-settings').then(({ initPlatformSettings }) => initPlatformSettings());
}

if (page === 'admin-destinations') {
    import('./pages/admin/destinations').then(({ initDestinations }) => initDestinations());
}

if (page === 'admin-events') {
    import('./pages/admin/events').then(({ initEvents }) => initEvents());
}

if (page === 'admin-experiences') {
    import('./pages/admin/experiences').then(({ initExperiences }) => initExperiences());
}

if (page === 'admin-activities') {
    import('./pages/admin/activities').then(({ initActivities }) => initActivities());
}

if (page === 'admin-trips') {
    import('./pages/admin/trips').then(({ initTrips }) => initTrips());
}

if (page === 'admin-itinerary-items') {
    import('./pages/admin/itinerary-items').then(({ initItineraryItems }) => initItineraryItems());
}

if (page === 'admin-payments') {
    import('./pages/admin/payments').then(({ initPayments }) => initPayments());
}

if (page === 'admin-users') {
    import('./pages/admin/users').then(({ initUsers }) => initUsers());
}

if (page === 'admin-providers') {
    import('./pages/admin/providers').then(({ initProviders }) => initProviders());
}

if (page === 'admin-services') {
    import('./pages/admin/services').then(({ initServices }) => initServices());
}

if (page === 'workspace') {
    import('./pages/home').then(({ initHome }) => initHome());
}
