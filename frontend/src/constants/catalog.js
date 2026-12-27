export const PAGE_LIMIT = 12

export const GENDER_LABELS = {
  ALL: 'Tất cả',
  MEN: 'Nam',
  WOMEN: 'Nữ',
  UNISEX: 'Unisex',
}

export const GENDER_OPTIONS = [
  { value: '', label: GENDER_LABELS.ALL },
  { value: 'MEN', label: GENDER_LABELS.MEN },
  { value: 'WOMEN', label: GENDER_LABELS.WOMEN },
  { value: 'UNISEX', label: GENDER_LABELS.UNISEX },
]

export const SORT_OPTIONS = [
  { value: 'newest', label: 'Mới nhất' },
  { value: 'price_asc', label: 'Giá: Thấp đến cao' },
  { value: 'price_desc', label: 'Giá: Cao đến thấp' },
  { value: 'name_asc', label: 'Tên: A - Z' },
]

export const NAV_MENU = [
  {
    key: 'ALL',
    label: 'Tất cả',
    filter: { gender: '', categoryId: '', q: '' },
    children: [],
  },
  {
    key: 'MEN',
    label: 'Nam',
    filter: { gender: 'MEN', categoryId: '', q: '' },
    children: [
      { label: 'Tất cả đồ Nam', gender: 'MEN', categoryId: '', q: '' },
      { label: 'Áo sơ mi', gender: 'MEN', categoryId: '1', q: 'sơ mi' },
      { label: 'Quần short', gender: 'MEN', categoryId: '2', q: 'short' },
      { label: 'Quần tây', gender: 'MEN', categoryId: '2', q: 'tây' },
      { label: 'Giày lười', gender: 'MEN', categoryId: '4', q: 'lười' },
      { label: 'Thắt lưng da', gender: 'MEN', categoryId: '5', q: 'thắt lưng' },
    ],
  },
  {
    key: 'WOMEN',
    label: 'Nữ',
    filter: { gender: 'WOMEN', categoryId: '', q: '' },
    children: [
      { label: 'Tất cả đồ Nữ', gender: 'WOMEN', categoryId: '', q: '' },
      { label: 'Áo kiểu nữ', gender: 'WOMEN', categoryId: '1', q: 'áo' },
      { label: 'Váy & Đầm', gender: 'WOMEN', categoryId: '3', q: '' },
      { label: 'Chân váy chữ A', gender: 'WOMEN', categoryId: '3', q: 'chân váy' },
      { label: 'Dép sandal', gender: 'WOMEN', categoryId: '4', q: 'sandal' },
    ],
  },
  {
    key: 'UNISEX',
    label: 'Unisex',
    filter: { gender: 'UNISEX', categoryId: '', q: '' },
    children: [
      { label: 'Tất cả Unisex', gender: 'UNISEX', categoryId: '', q: '' },
      { label: 'Áo thun', gender: 'UNISEX', categoryId: '1', q: 'thun' },
      { label: 'Áo hoodie', gender: 'UNISEX', categoryId: '1', q: 'hoodie' },
      { label: 'Quần jean', gender: 'UNISEX', categoryId: '2', q: 'jean' },
      { label: 'Giày sneaker', gender: 'UNISEX', categoryId: '4', q: 'sneaker' },
    ],
  },
  {
    key: 'SHOES',
    label: 'Giày dép',
    filter: { gender: '', categoryId: '4', q: '' },
    children: [
      { label: 'Tất cả giày dép', gender: '', categoryId: '4', q: '' },
      { label: 'Giày sneaker', gender: '', categoryId: '4', q: 'sneaker' },
      { label: 'Giày lười da', gender: '', categoryId: '4', q: 'lười' },
      { label: 'Dép sandal', gender: '', categoryId: '4', q: 'sandal' },
    ],
  },
  {
    key: 'ACCESSORIES',
    label: 'Phụ kiện',
    filter: { gender: '', categoryId: '5', q: '' },
    children: [
      { label: 'Tất cả phụ kiện', gender: '', categoryId: '5', q: '' },
      { label: 'Nón lưỡi trai', gender: '', categoryId: '5', q: 'nón' },
      { label: 'Thắt lưng da', gender: '', categoryId: '5', q: 'thắt lưng' },
      { label: 'Túi tote vải', gender: '', categoryId: '5', q: 'túi' },
    ],
  },
]
