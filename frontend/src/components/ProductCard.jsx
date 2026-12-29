import { useState } from 'react'
import { GENDER_LABELS, formatPriceVND } from '../api/client'

// Hiển thị hình minh họa SVG tương ứng với tên danh mục khi sản phẩm chưa có ảnh
function CategoryArtwork({ categoryName }) {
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

  if (key.includes('giày') || key.includes('dép')) {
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

  if (key.includes('phụ kiện')) {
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

// Hiển thị thẻ thông tin tóm tắt của một sản phẩm trong lưới
export default function ProductCard({ product, onSelect }) {
  const [imgError, setImgError] = useState(false)
  const variants = product.variants || []
  const uniqueSizes = [...new Set(variants.map((v) => v.size))]
  const uniqueColors = [...new Set(variants.map((v) => v.color))]
  const inStock = (product.total_stock ?? 0) > 0

  return (
    <article className="product-card" onClick={() => onSelect(product)}>
      <div className="product-media">
        {product.image_url && !imgError ? (
          <img
            src={product.image_url}
            alt={product.name}
            loading="lazy"
            onError={() => setImgError(true)}
          />
        ) : (
          <div className="product-placeholder">
            <CategoryArtwork categoryName={product.category_name} />
            <span className="placeholder-label">{product.category_name}</span>
          </div>
        )}

        <div className="product-badges">
          <span className="badge badge-gender">
            {GENDER_LABELS[product.gender] || product.gender}
          </span>
          <span className={`badge ${inStock ? 'badge-stock' : 'badge-out'}`}>
            {inStock ? `Còn ${product.total_stock}` : 'Hết hàng'}
          </span>
        </div>
      </div>

      <div className="product-body">
        <div className="product-meta-row">
          <span className="product-category">{product.category_name}</span>
          <span className="product-id">#{product.id}</span>
        </div>

        <h3 className="product-title">{product.name}</h3>
        <p className="product-desc">
          {product.description || 'Thiết kế tối giản, dễ phối đồ hằng ngày.'}
        </p>

        <div className="product-variants-preview">
          {uniqueSizes.length > 0 && (
            <div className="chip-row" title="Kích cỡ có sẵn">
              {uniqueSizes.slice(0, 4).map((size) => (
                <span key={size} className="mini-chip">
                  {size}
                </span>
              ))}
              {uniqueSizes.length > 4 && (
                <span className="mini-chip">+{uniqueSizes.length - 4}</span>
              )}
            </div>
          )}
          {uniqueColors.length > 0 && (
            <span className="color-summary">{uniqueColors.join(' · ')}</span>
          )}
        </div>

        <div className="product-footer">
          <strong className="product-price">{formatPriceVND(product.price)}</strong>
          <button
            type="button"
            className="btn-detail"
            onClick={(e) => {
              e.stopPropagation()
              onSelect(product)
            }}
          >
            Xem chi tiết
          </button>
        </div>
      </div>
    </article>
  )
}
