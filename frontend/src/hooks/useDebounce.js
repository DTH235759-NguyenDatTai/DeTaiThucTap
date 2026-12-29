import { useEffect, useState } from 'react'

// Trì hoãn cập nhật giá trị sau khoảng thời gian delayMs để giảm số lần gọi API
export function useDebounce(value, delayMs = 300) {
  const [debouncedValue, setDebouncedValue] = useState(value)

  useEffect(() => {
    const timer = setTimeout(() => {
      setDebouncedValue(value)
    }, delayMs)

    return () => clearTimeout(timer)
  }, [value, delayMs])

  return debouncedValue
}
