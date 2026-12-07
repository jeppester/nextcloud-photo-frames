import { css } from "../vendor/emotion-css.min.mjs";
import {
  html,
  useEffect,
  useRef,
  useState,
} from "../vendor/htm-preact-standalone.min.mjs";

const PADDING = "0.4rem";
const NAME_INPUT_BREAKPOINT = "600px"

const styles = {
  title: css`
    display: flex;
    align-items: center;
    gap: 0.25rem;
    margin: 0 !important;
    /* Offset the input's padding and border so its text stays aligned
       with the breadcrumbs above it */
    margin-left: calc(-1 * ${PADDING}) !important;
  `,
  // Sizes the input to its text: a hidden copy of the text sets the width
  // and the input is laid over it
  sizer: css`
    position: relative;
    display: block;
    min-width: 0;
    max-width: 30rem;
  `,
  mirror: css`
    display: block;
    visibility: hidden;
    overflow: hidden;
    white-space: pre;
    padding: 0 ${PADDING};
  `,
  input: css`
    position: absolute;
    inset: 0;
    display: block !important;
    width: 100% !important;
    min-width: 0 !important;
    margin: 0 !important;
    padding: 0 ${PADDING} !important;
    min-height: 0 !important;
    height: auto !important;
    font: inherit !important;
    color: inherit !important;
    background-color: transparent !important;
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    outline: none !important;
    text-overflow: ellipsis;
    cursor: text;

    @media (max-width: ${NAME_INPUT_BREAKPOINT}) {
      text-decoration: underline solid var(--color-text-maxcontrast) 2px;
      text-underline-offset: .3em;
    }

    &:focus {
      border-color: var(--color-main-text) !important;
    }

    &::placeholder {
      font: inherit !important;
      color: var(--color-text-maxcontrast);
    }
  `,
  pencil: css`
    display: inline-flex !important;
    flex: 0 0 auto;
    align-items: center;
    justify-content: center;
    width: 2rem !important;
    height: 2rem !important;
    min-width: 0 !important;
    min-height: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    border: none !important;
    border-radius: 50% !important;
    background: transparent !important;
    color: var(--color-text-maxcontrast) !important;
    cursor: pointer;

    svg {
      width: 1.3rem;
      height: 1.3rem;
    }

    &:hover,
    &:focus-visible {
      background-color: var(--color-background-hover) !important;
      color: var(--color-main-text) !important;
    }

    /* Desktop only: there's no room next to the save button on mobile */
    @media (max-width: ${NAME_INPUT_BREAKPOINT}) {
      display: none !important;
    }
  `,
};

export default function TitleInput(props) {
  const { name, value: initialValue, placeholder, autoFocus } = props;
  const [value, setValue] = useState(initialValue || "");
  const inputRef = useRef();

  useEffect(() => {
    if (autoFocus) inputRef.current?.focus();
  }, []);

  const handleEdit = () => {
    const input = inputRef.current;
    input.focus();
    input.setSelectionRange(input.value.length, input.value.length);
  };

  return html`
    <h2 className=${styles.title}>
      <span className=${styles.sizer}>
        <span className=${styles.mirror} aria-hidden="true">
          ${value || placeholder}${" "}
        </span>
        <input
          className=${styles.input}
          name=${name}
          value=${value}
          placeholder=${placeholder}
          aria-label=${placeholder}
          ref=${inputRef}
          autocomplete="off"
          required
          onInput=${(e) => setValue(e.target.value)}
        />
      </span>
      <button
        type="button"
        className=${styles.pencil}
        title="Rename frame"
        aria-label="Rename frame"
        onClick=${handleEdit}
      >
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path
            fill="currentColor"
            d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"
          />
        </svg>
      </button>
    </h2>
  `;
}
