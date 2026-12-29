import { useEffect, useState } from 'react'
import { GENDER_LABELS } from '../../constants/catalog'
import { formatPriceVND } from '../../utils/format'

// Hiển thị modal chi tiết sản phẩm và cho phép chọn biến thể size/màu
export default function ProductModal({ product, onClose }) {
  const variants = product?.variants || []
  const [selectedId, setSelectedId] = useState(variants[0]?.id ?? null)

  useEffect(() => {
    if (!product) return
    // Đóng modal khi người dùng nhấn phím Escape
    const handleKeyDown = (e) => {
      if (e.key === 'Escape') onClose()
    }
    window.addEventListener('keydown', handleKeyDown)
    return () => window.removeEventListener('keydown', handleKeyDown)
  }, [product, onClose])

  if (!product) return null

  const activeVariant = variants.find((v) => v.id === selectedId) || variants[0] || null

  return (
    <div className="modal-backdrop" onClick={onClose} role="presentation">
      <div
        className="modal-panel"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-product-title"
        onClick={(e) => e.stopPropagation()}
      >
        <button
          type="button"
          className="modal-close"
          onClick={onClose}
          aria-label="Đóng chi tiết sản phẩm"
        >
          ✕
        </button>

        <div className="modal-grid">
          <div className="modal-media">
            {product.image_url ? (
              <img src={product.image_url} alt={product.name} />
            ) : (
              <div className="modal-placeholder">
                <span className="modal-placeholder-cat">{product.category_name}</span>
                <span className="modal-placeholder-name">{product.name}</span>
                <span className="modal-placeholder-hint">
                  Chưa có ảnh sản phẩm (image_url = null)
                </span>
              </div>
            )}
          </div>

          <div className="modal-info">
            <div className="modal-tags">
              <span className="badge badge-category">{product.category_name}</span>
              <span className="badge badge-gender">
                {GENDER_LABELS[product.gender] || product.gender}
              </span>
            </div>

            <h2 id="modal-product-title" className="modal-title">
              {product.name}
            </h2>

            <div className="modal-price">{formatPriceVND(product.price)}</div>

            <p className="modal-desc">
              {product.description || 'Chưa có mô tả chi tiết cho sản phẩm này.'}
            </p>

            <div className="modal-variants">
              <div className="modal-variants-header">
                <span>Biến thể (Size / Màu)</span>
                <span>Tổng tồn kho: {product.total_stock ?? 0}</span>
              </div>

              {variants.length === 0 ? (
                <p className="empty-variants">Sản phẩm chưa có biến thể nào.</p>
              ) : (
                <div className="variant-list">
                  {variants.map((variant) => {
                    const isSelected = activeVariant?.id === variant.id
                    return (
                      <button
                        key={variant.id}
                        type="button"
                        className={`variant-option ${isSelected ? 'is-selected' : ''} ${
                          variant.stock <= 0 ? 'is-empty' : ''
                        }`}
                        onClick={() => setSelectedId(variant.id)}
                      >
                        <span className="variant-label">
                          {variant.size} · {variant.color}
                        </span>
                        <span className="variant-stock">
                          {variant.stock > 0 ? `Còn ${variant.stock}` : 'Hết'}
                        </span>
                      </button>
                    )
                  })}
                </div>
              )}
            </div>

            {activeVariant && (
              <div className="selected-variant-box">
                <div>
                  Đã chọn: <strong>Size {activeVariant.size}</strong> — Màu{' '}
                  <strong>{activeVariant.color}</strong>
                </div>
                <div>
                  Variant ID: <code>#{activeVariant.id}</code> · Tồn kho:{' '}
                  <strong>{activeVariant.stock}</strong>
                </div>
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  )
}
