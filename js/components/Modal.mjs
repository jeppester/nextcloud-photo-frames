import {
  html,
  render,
  useEffect,
  useLayoutEffect,
  useRef,
  useState,
} from "../vendor/htm-preact-standalone.min.mjs";
import { css, cx } from "../vendor/emotion-css.min.mjs";

const styles = {
  backdrop: css`
    position: fixed;
    z-index: 2001 /* nextcloud header has 2000 */;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(0, 0, 0, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
  `,
  container: css`
    background-color: var(--color-main-background);
    width: calc(100% - 2rem);
    max-width: 30rem;
    max-height: calc(100% - 2rem);
    padding: 1rem;
    display: flex;
    gap: 1rem;
    flex-direction: column;
    border-radius: 0.5rem;
    box-shadow: 0px 10px 50px rgba(0, 0, 0, 0.4);
  `,
};

/**
 * Dialog shell: dimmed backdrop, centered container and scroll lock.
 * `onClose` is called on backdrop click, and on Escape when `closeOnEscape`.
 *
 * Rendered into its own container (a portal) at the end of #content, so it
 * can contain its own <form> without being nested in the page's form, while
 * still getting the app's styles that are scoped to #content.
 */
export default function Modal(props) {
  const { className, onClose, closeOnEscape, label, children } = props;
  const onCloseRef = useRef(onClose);
  onCloseRef.current = onClose;
  const [portal] = useState(() => document.createElement("div"));

  useLayoutEffect(() => {
    const content = document.body.querySelector("#content");
    (content || document.body).appendChild(portal);
    document.body.style.overflow = "hidden";
    // Let the backdrop stack above the Nextcloud header
    if (content) content.style.position = "static";

    return () => {
      render(null, portal);
      portal.remove();
      document.body.style.overflow = "";
      if (content) content.style.position = "";
    };
  }, []);

  useEffect(() => {
    if (!closeOnEscape) return;

    const handleKeyDown = (event) => {
      if (event.key === "Escape") onCloseRef.current(event);
    };
    document.addEventListener("keydown", handleKeyDown);
    return () => document.removeEventListener("keydown", handleKeyDown);
  }, [closeOnEscape]);

  useLayoutEffect(() => {
    render(
      html`
        <div
          className=${styles.backdrop}
          onClick=${(e) =>
            e.target === e.currentTarget && onCloseRef.current(e)}
        >
          <div
            className=${cx(styles.container, className)}
            role="dialog"
            aria-modal="true"
            aria-label=${label}
          >
            ${children}
          </div>
        </div>
      `,
      portal
    );
  });

  return null;
}
