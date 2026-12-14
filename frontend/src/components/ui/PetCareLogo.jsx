export function PetCareLogo({ className = 'h-6 w-6', ...props }) {
  return (
    <svg
      xmlns="http://www.w3.org/2000/svg"
      viewBox="7 9 50 47"
      fill="none"
      aria-hidden="true"
      className={className}
      {...props}
    >
      <g stroke="currentColor" strokeWidth="2.8" strokeLinecap="round" strokeLinejoin="round">
        <path d="M17.8 29 C17.2 22 17.4 14.2 19.6 13.4 C21.8 12.6 25.2 17.5 27.4 20 C30.2 19.2 33.8 19.2 36.6 20 C38.8 17.5 42.2 12.6 44.4 13.4 C46.6 14.2 46.8 22 46.2 29 C45.6 38.6 39.8 44.2 32 44.2 C24.2 44.2 18.4 38.6 17.8 29 Z" />
        <path d="M22 21.6 C11.8 21.8 11.2 31.8 19.6 38.4" />
        <path d="M42 21.6 C52.2 21.8 52.8 31.8 44.4 38.4" />
        <path d="M32 44.2 C32 52.8 42.5 54.6 48 46.8" />
      </g>
      <g fill="currentColor">
        <circle cx="22" cy="21.6" r="2.3" />
        <circle cx="42" cy="21.6" r="2.3" />
        <path d="M49.2 48.4 C44.16 44.88 43.71 40.79 46.74 40.34 C48.36 40.12 49.2 41.69 49.2 42.58 C49.2 41.69 50.04 40.12 51.66 40.34 C54.69 40.79 54.24 44.88 49.2 48.4 Z" />
      </g>
    </svg>
  )
}
