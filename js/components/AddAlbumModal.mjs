import {
  html,
  useEffect,
  useRef,
  useState,
} from "../vendor/htm-preact-standalone.min.mjs";
import { css } from "../vendor/emotion-css.min.mjs";
import Modal from "./Modal.mjs";

const styles = {
  modal: css`
    form {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    h3 {
      margin: 0;
    }

    p {
      margin: 0;
    }

    select {
      width: 100%;
      margin: 0;
    }

    .actions {
      display: flex;
      justify-content: space-between;
    }
  `,
};

export default function AddAlbumModal(props) {
  const { albums, onCancel, onSubmit } = props;
  const [albumId, setAlbumId] = useState("");
  const selectRef = useRef(null);

  useEffect(() => {
    selectRef.current?.focus();
  }, []);

  const handleCancel = (event) => {
    event.preventDefault();
    onCancel();
  };

  const handleSubmit = (event) => {
    event.preventDefault();
    if (albumId === "") return;
    onSubmit(albumId);
  };

  // Browsers only submit forms on Enter from text inputs, not from selects
  const handleSelectKeyDown = (event) => {
    if (event.key !== "Enter") return;
    event.preventDefault();
    event.currentTarget.form.requestSubmit();
  };

  return html`
    <${Modal}
      className=${styles.modal}
      label="Add album"
      closeOnEscape
      onClose=${handleCancel}
    >
      <form onSubmit=${handleSubmit}>
        <h3>Add album</h3>

        ${albums.length > 0
          ? html`
              <select
                ref=${selectRef}
                value=${albumId}
                required
                onChange=${({ target: { value } }) => setAlbumId(value)}
                onKeyDown=${handleSelectKeyDown}
              >
                <option value="" disabled>Choose album</option>
                ${albums.map(
                  (album) => html`
                    <option key=${album.id} value=${album.id}>
                      ${album.title}
                    </option>
                  `
                )}
              </select>
            `
          : html`
              <p>
                There are no more albums to add. Create albums in the Photos
                app.
              </p>
            `}

        <div className="actions">
          <button type="button" onClick=${handleCancel}>Cancel</button>
          <button
            type="submit"
            className="primary"
            disabled=${albumId === ""}
          >
            Add
          </button>
        </div>
      </form>
    <//>
  `;
}
