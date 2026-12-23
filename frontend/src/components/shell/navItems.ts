/**
 * Menu chính ở sidebar. `icon` là nội dung SVG (24x24, nét) chép từ giao diện gốc.
 * `match`: các đường dẫn con vẫn tô sáng mục này.
 */
export interface NavItem { to: string; label: string; icon: string; match: string[] }

export const NAV: NavItem[] = [
  { to: '/hom-nay', label: 'Hôm nay', match: ['/hom-nay'],
    icon: '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>' },
  { to: '/hoc', label: 'Học', match: ['/hoc', '/tu-vung'],
    icon: '<rect width="16" height="20" x="2" y="2" rx="2"/><path d="M8 2v20"/><path d="M20 6h2a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-12a2 2 0 0 1-2-2v-2"/>' },
  { to: '/luyen-tap', label: 'Luyện tập', match: ['/luyen-tap', '/try', '/ngan-hang'],
    icon: '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 12.65-8.58 3.9a2 2 0 0 1-1.66 0L2.6 12.65"/><path d="m22 17.65-8.58 3.9a2 2 0 0 1-1.66 0L2.6 17.65"/>' },
  { to: '/de-thi', label: 'Đề thi', match: ['/de-thi', '/ket-qua'],
    icon: '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>' },
  { to: '/tien-do', label: 'Tiến độ', match: ['/tien-do', '/lo-trinh'],
    icon: '<line x1="18" x2="18" y1="20" y2="10"/><line x1="12" x2="12" y1="20" y2="4"/><line x1="6" x2="6" y1="20" y2="14"/>' },
  { to: '/tai-khoan', label: 'Tài khoản', match: ['/tai-khoan'],
    icon: '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>' },
]

/** Admin chỉ quản trị hệ thống: menu riêng, không có các mục học */
export const ADMIN_NAV: NavItem[] = [
  { to: '/admin', label: 'Tổng quan', match: [], icon: NAV[0]!.icon }, // match rỗng: chỉ sáng ở đúng /admin
  { to: '/admin/cau-hoi', label: 'Câu hỏi', match: ['/admin/cau-hoi', '/admin/nhom'],
    icon: '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>' },
  { to: '/admin/de-thi', label: 'Đề thi', match: ['/admin/de-thi'], icon: NAV.find((n) => n.to === '/de-thi')!.icon },
  { to: '/admin/tu-vung', label: 'Từ vựng', match: ['/admin/tu-vung'], icon: NAV.find((n) => n.to === '/hoc')!.icon },
  { to: '/admin/chat-luong', label: 'Chất lượng', match: ['/admin/chat-luong'],
    icon: '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>' },
  { to: '/admin/nguoi-dung', label: 'Người dùng', match: ['/admin/nguoi-dung'],
    icon: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>' },
  NAV.find((n) => n.to === '/tai-khoan')!,
]

export const GEAR = '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>'
