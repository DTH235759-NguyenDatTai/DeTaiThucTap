// Định dạng giá tiền sang chuỗi tiền tệ Việt Nam Đồng (VND)
export function formatPriceVND(price) {
  return new Intl.NumberFormat('vi-VN', {
    style: 'currency',
    currency: 'VND',
    maximumFractionDigits: 0,
  }).format(Number(price) || 0)
}
