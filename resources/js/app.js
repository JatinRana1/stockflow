import '@fontsource-variable/inter/index.css';
import Alpine from 'alpinejs';
import {
    createIcons, Layers, LayoutDashboard, Package, Tags, Truck, Users, ShoppingCart,
    Receipt, ArrowLeftRight, ChartColumn, UserCog, Settings, PanelLeft, ChevronDown,
    IndianRupee, TriangleAlert, ChartLine, LogOut, X,
} from 'lucide';

createIcons({ icons: {
    Layers, LayoutDashboard, Package, Tags, Truck, Users, ShoppingCart,
    Receipt, ArrowLeftRight, ChartColumn, UserCog, Settings, PanelLeft, ChevronDown,
    IndianRupee, TriangleAlert, ChartLine, LogOut, X,
}, attrs: { 'aria-hidden': 'true' } });
Alpine.start();
