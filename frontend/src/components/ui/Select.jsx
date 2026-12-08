import { useId } from 'react'

export function Select({
  id,
  label,
  error,
  hint,
  options,
  children,
  className = '',
  ref,
  ...props
}) {
  const generatedId = useId()
  const selectId = id || generatedId
  const messageId = error || hint ? `${selectId}-message` : undefined

  return (
    <div className="space-y-1.5">
      {label ? (
        <label htmlFor={selectId} className="block text-sm font-semibold text-slate-700">
          {label}
        </label>
      ) : null}

      <select
        id={selectId}
        ref={ref}
        aria-invalid={error ? 'true' : undefined}
        aria-describedby={messageId}
        className={`w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-900 transition focus:outline-none focus:ring-2 ${
          error
            ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20'
            : 'border-slate-200 focus:border-teal-500 focus:ring-teal-500/20'
        } ${className}`}
        {...props}
      >
        {options
          ? options.map((opt) => (
              <option key={String(opt.value)} value={opt.value}>
                {opt.label}
              </option>
            ))
          : children}
      </select>

      {error ? (
        <p id={messageId} className="text-xs font-medium text-rose-600">{error}</p>
      ) : hint ? (
        <p id={messageId} className="text-xs text-slate-500">{hint}</p>
      ) : null}
    </div>
  )
}
