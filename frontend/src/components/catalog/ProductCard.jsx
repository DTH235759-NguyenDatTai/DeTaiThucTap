import { useState } from 'react'
import { GENDER_LABELS } from '../../constants/catalog'
import { formatPriceVND } from '../../utils/format'
import CategoryArtwork from '../common/CategoryArtwork'

// Hiển thị thẻ sản phẩm gồm ảnh/artwork, nhãn tồn kho, biến thể và giá bán
export default function ProductCard({ product, onSelect }) {
  const [imgError, setImgError] = useState(false)
  const variants = product.variants || []
  const uniqueSizes = [...new Set(variants.map((v) => v.size))]
  const uniqueColors = [...new Set(variants.map((v) => v.color))]
  const inStock = (product.total_stock ?? 0) > 0

  return (
    <article
      className="product-card card h-100 border overflow-hidden"
      onClick={() => onSelect(product)}
    >
      <div className="product-media position-relative overflow-hidden">
        {product.image_url && !imgError ? (
          <img
            src={product.image_url}
            alt={product.name}
            className="w-100 h-100 d-block"
            loading="lazy"
            onError={() => setImgError(true)}
          />
        ) : (
          <div className="product-placeholder w-100 h-100 d-flex flex-column align-items-center justify-content-center gap-2">
            <CategoryArtwork categoryName={product.category_name} />
            <span className="placeholder-label fw-semibold text-uppercase">
              {product.category_name}
            </span>
          </div>
        )}

        <div className="position-absolute top-0 start-0 end-0 p-2 d-flex justify-content-between gap-1">
          <span className="badge badge-gender rounded-pill border fw-semibold">
            {GENDER_LABELS[product.gender] || product.gender}
          </span>
          <span
            className={`badge rounded-pill fw-semibold ${inStock ? 'badge-stock' : 'badge-out'}`}
          >
            {inStock ? `Còn ${product.total_stock}` : 'Hết hàng'}
          </span>
        </div>
      </div>

      <div className="card-body d-flex flex-column p-3">
        <div className="d-flex justify-content-between align-items-center small text-body-secondary mb-1">
          <span className="text-accent fw-semibold">{product.category_name}</span>
          <span>#{product.id}</span>
        </div>

        <h3 className="fs-6 fw-bold lh-sm text-dark mb-1">{product.name}</h3>
        <p className="product-desc small text-body-secondary mb-3">
          {product.description || 'Thiết kế tối giản, dễ phối đồ hằng ngày.'}
        </p>

        <div className="mt-auto mb-3 d-flex flex-column gap-1">
          {uniqueSizes.length > 0 && (
            <div className="d-flex flex-wrap gap-1" title="Kích cỡ có sẵn">
              {uniqueSizes.slice(0, 4).map((size) => (
                <span key={size} className="mini-chip badge text-dark border fw-semibold">
                  {size}
                </span>
              ))}
              {uniqueSizes.length > 4 && (
                <span className="mini-chip badge text-dark border fw-semibold">
                  +{uniqueSizes.length - 4}
                </span>
              )}
            </div>
          )}
          {uniqueColors.length > 0 && (
            <span className="small text-body-secondary text-truncate">
              {uniqueColors.join(' · ')}
            </span>
          )}
        </div>

        <div className="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
          <strong className="fs-6 fw-bold text-dark">{formatPriceVND(product.price)}</strong>
          <button
            type="button"
            className="btn btn-outline-dark btn-sm fw-semibold rounded-3"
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
