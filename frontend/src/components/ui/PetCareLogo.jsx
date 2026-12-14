export function PetCareLogo({ className = 'h-6 w-6', ...props }) {
  return (
    <svg
      xmlns="http://www.w3.org/2000/svg"
      viewBox="8 8 48 48"
      fill="currentColor"
      aria-hidden="true"
      className={className}
      {...props}
    >
      <ellipse cx="15.5" cy="29" rx="4.6" ry="6.2" transform="rotate(-24 15.5 29)" />
      <ellipse cx="25.5" cy="19.5" rx="4.8" ry="6.6" transform="rotate(-9 25.5 19.5)" />
      <ellipse cx="38.5" cy="19.5" rx="4.8" ry="6.6" transform="rotate(9 38.5 19.5)" />
      <ellipse cx="48.5" cy="29" rx="4.6" ry="6.2" transform="rotate(24 48.5 29)" />
      <path
        fillRule="evenodd"
        clipRule="evenodd"
        d="M32 29.5 C38.5 29.5 46.5 36 46 44 C45.6 49.5 41 52.5 36.2 51.2 C34.4 50.7 33.2 49.8 32 49.8 C30.8 49.8 29.6 50.7 27.8 51.2 C23 52.5 18.4 49.5 18 44 C17.5 36 25.5 29.5 32 29.5 Z M30 35 L30 38.8 L26.2 38.8 L26.2 42.8 L30 42.8 L30 46.6 L34 46.6 L34 42.8 L37.8 42.8 L37.8 38.8 L34 38.8 L34 35 Z"
      />
    </svg>
  )
}
