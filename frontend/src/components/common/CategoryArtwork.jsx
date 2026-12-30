// Render biểu tượng SVG minh họa theo tên danh mục khi thiếu ảnh sản phẩm
export default function CategoryArtwork({ categoryName }) {
  const key = (categoryName || '').toLowerCase()

  if (key.includes('quần')) {
    return (
      <svg viewBox="0 0 80 80" className="product-placeholder-svg" aria-hidden="true">
        <path
          d="M24 14h32l4 52H45l-5-30-5 30H20l4-52Z"
          fill="none"
          stroke="currentColor"
          strokeWidth="2.2"
          strokeLinejoin="round"
        />
        <path d="M24 22h32" stroke="currentColor" strokeWidth="2" />
      </svg>
    )
  }

  if (key.includes('váy') || key.includes('đầm')) {
    return (
      <svg viewBox="0 0 80 80" className="product-placeholder-svg" aria-hidden="true">
        <path
          d="M31 14h18l-2 16 15 36H18l15-36-2-16Z"
          fill="none"
          stroke="currentColor"
          strokeWidth="2.2"
          strokeLinejoin="round"
        />
        <path d="M29 30h22" stroke="currentColor" strokeWidth="2" />
      </svg>
    )
  }

  if (
    key.includes('giày') ||
    key.includes('dép') ||
    key.includes('sandal') ||
    key.includes('boot') ||
    key.includes('crocs')
  ) {
    return (
      <svg viewBox="0 0 80 80" className="product-placeholder-svg" aria-hidden="true">
        <path
          d="M14 50c0-8 4-18 10-20l8 8c6 5 14 7 24 8 6 1 10 4 10 9v5H14V50Z"
          fill="none"
          stroke="currentColor"
          strokeWidth="2.2"
          strokeLinejoin="round"
        />
        <path d="M14 55h52" stroke="currentColor" strokeWidth="2" />
      </svg>
    )
  }

  if (
    key.includes('phụ kiện') ||
    key.includes('thắt lưng') ||
    key.includes('nón') ||
    key.includes('túi') ||
    key.includes('charm')
  ) {
    return (
      <svg viewBox="0 0 80 80" className="product-placeholder-svg" aria-hidden="true">
        <rect
          x="20"
          y="28"
          width="40"
          height="34"
          rx="4"
          fill="none"
          stroke="currentColor"
          strokeWidth="2.2"
        />
        <path
          d="M30 28v-6a10 10 0 0 1 20 0v6"
          fill="none"
          stroke="currentColor"
          strokeWidth="2.2"
        />
      </svg>
    )
  }

  return (
    <svg viewBox="0 0 80 80" className="product-placeholder-svg" aria-hidden="true">
      <path
        d="M27 16 14 26l8 10 7-4v32h22V32l7 4 8-10-13-10c-3 4-7 6-13 6s-10-2-13-6Z"
        fill="none"
        stroke="currentColor"
        strokeWidth="2.2"
        strokeLinejoin="round"
      />
    </svg>
  )
}
