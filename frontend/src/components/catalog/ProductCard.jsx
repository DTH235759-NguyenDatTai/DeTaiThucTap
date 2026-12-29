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
