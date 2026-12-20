import { ChartNoAxesColumn, Columns2, FileText, House, Layers, User, Wrench } from 'lucide-vue-next'

/** Menu chính ở sidebar. `match`: các đường dẫn con vẫn tô sáng mục này */
export const NAV = [
  { to: '/hom-nay', label: 'Hôm nay', icon: House, match: ['/hom-nay'] },
  { to: '/hoc', label: 'Học', icon: Columns2, match: ['/hoc', '/tu-vung'] },
  { to: '/luyen-tap', label: 'Luyện tập', icon: Layers, match: ['/luyen-tap', '/try', '/ngan-hang'] },
  { to: '/de-thi', label: 'Đề thi', icon: FileText, match: ['/de-thi', '/ket-qua'] },
  { to: '/tien-do', label: 'Tiến độ', icon: ChartNoAxesColumn, match: ['/tien-do'] },
  { to: '/tai-khoan', label: 'Tài khoản', icon: User, match: ['/tai-khoan'] },
]
export const ADMIN_NAV = { to: '/admin', label: 'Quản trị', icon: Wrench, match: ['/admin'] }
