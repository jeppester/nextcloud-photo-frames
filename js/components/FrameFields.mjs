import {
  html,
  useState,
  useEffect,
  useRef,
} from "../vendor/htm-preact-standalone.min.mjs";
import Frame from "./Frame.mjs";
import { css } from "../vendor/emotion-css.min.mjs";
import Schedule from "./Schedule.mjs";
import nPhotos from "../utils/nPhotos.mjs";
import Screen from "./Screen.mjs";
import RadioButtons from "./RadioButtons.mjs";
import JavascriptModal from "./JavascriptModal.mjs";
import AddAlbumModal from "./AddAlbumModal.mjs";

const rotationsOptionsForUnit = {
  day: [1, 2, 3, 4, 6, 8, 12],
  hour: [1, 2, 3, 4, 6, 10, 15, 20, 30],
  minute: [1, 2, 3, 4, 6],
};

const getClosestOption = (options, current) =>
  options.find((option) => option >= current) || options.at(-1);

const styles = {
  frameFields: css`
    display: flex;
    flex-direction: row;
    width: 100%;
    max-width: 1600px;
    gap: 3rem;

    @media screen and (max-width: 800px) {
      flex-direction: column;
      gap: 0;
    }

    > * {
      flex: 1 1 1%;
      min-width: 0;
    }

    input,
    select {
      height: auto;
    }
  `,
  sourcesHeader: css`
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-top: 1.5rem;
    margin-bottom: 0.6rem;

    h3 {
      margin: 0 !important;
    }
  `,
  addSource: css`
    margin: 0 !important;
  `,
  noSources: css`
    position: relative;
    margin: 0 !important;
  `,
  linkButton: css`
    display: inline !important;
    min-height: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    border: none !important;
    background: none !important;
    font: inherit !important;
    color: var(--color-primary) !important;
    text-decoration: underline;
    cursor: pointer;
  `,
  // Invisible but focusable, so the browser can show its validation bubble
  validityInput: css`
    position: absolute;
    left: 0;
    bottom: 0;
    width: 1px !important;
    height: 1px !important;
    min-height: 0 !important;
    padding: 0 !important;
    border: none !important;
    opacity: 0;
    pointer-events: none;
  `,
  sourceList: css`
    list-style: none;
    margin: 0 0 0.4rem 0 !important;
    padding: 0;
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;

    li {
      list-style: none;
      margin: 0;
      flex: 0 1 auto;
      max-width: 100%;
      min-width: 0;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0 0 0 0.85rem;
      min-height: var(--default-clickable-area, 34px);
      border-radius: var(--border-radius-large, 10px);
      background-color: var(--color-background-dark);
    }
  `,
  sourceLabel: css`
    flex: 1 1 auto;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  `,
  removeSource: css`
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: var(--default-clickable-area) !important;
    height: var(--default-clickable-area) !important;
    min-height: 0 !important;
    min-width: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    border: none !important;
    border-top-left-radius: 0% !important;
    border-bottom-left-radius: 0% !important;
    background: transparent !important;
    color: var(--color-text-maxcontrast) !important;
    cursor: pointer;

    svg {
      width: 0.875rem;
      height: 0.875rem;
    }

    &:hover,
    &:focus-visible {
      background-color: var(--color-background-hover) !important;
      color: var(--color-main-text) !important;
    }
  `,
  radioButtons: css`
    margin-top: 1rem;
    display: flex;
    flex-direction: column;
  `,
  fieldTitle: css`
    margin-top: 1.5rem;
    margin-bottom: 0.3rem;
    font-size: 1.2rem;
    font-weight: 600;

    & + * {
      margin-top: 0 !important;
    }
  `,
  tip: css`
    font-style: italic;
    font-size: 0.9em;
    margin-top: 0.5rem !important;
    position: relative;
  `,
  previewAndDisplayOptions: css`
    display: flex;
    flex-direction: column;

    @media screen and (max-width: 768px) {
      flex-flow: column-reverse;
    }
  `,
  preview: css`
    margin-top: 1rem;
    display: flex;
    gap: 0.5rem;
  `,
  displayOptionsColumns: css`
    display: flex;

    > * {
      flex: 1 1 0%;
    }
  `,
  error: css`
    color: var(--color-error);
  `,
  screen: css`
    padding: 1rem;
    max-width: 400px;

    @media screen and (min-width: 600px) {
      max-width: 600px;
    }
    @media screen and (min-width: 1400px) {
      max-width: 600px;
    }
  `,
  backgroundInputs: css`
    display: inline-flex;
    align-items: center;
    gap: 0.2rem;

    > * {
      margin: 0 !important;
    }
  `,
  colorInput: css`
    display: inline-block !important;
    align-self: stretch;
    width: 2.2rem !important;
    padding: 0.2rem !important;
  `,
};

const testImageLandscape = {
  url: `${window.appPath}/img/landscape.jpg`,
  timestamp: new Date(),
  place: "A Beautiful Place",
};
const testImagePortrait = {
  url: `${window.appPath}/img/portrait.jpg`,
  timestamp: new Date(),
  place: "The Living Room",
};

export default function FrameFields(props) {
  const { frame, albums, requestToken } = props;
  const startDayAtRef = useRef();
  const addAlbumRef = useRef();

  // Fields
  const [data, setData] = useState({
    sourceMixing: frame.sourceMixing || "pool",
    selectionMethod: frame.selectionMethod || "latest",
    favorNewAdditions:
      frame.favorNewAdditions !== null ? frame.favorNewAdditions : false,
    showPhotoTimestamp:
      frame.showPhotoTimestamp !== null ? frame.showPhotoTimestamp : true,
    showPhotoPlace:
      frame.showPhotoPlace !== null ? frame.showPhotoPlace : false,
    showClock: frame.showClock !== null ? frame.showClock : false,
    photoSize: frame.photoSize || "smart-fit",
    backgroundType: frame.backgroundType || "aura",
    backgroundColor: frame.backgroundColor || "#000000",
    rotationUnit: frame.rotationUnit || "hour",
    rotationsPerUnit: frame.rotationsPerUnit || 1,
    startDayAt: frame.startDayAt || "07:00",
    endDayAt: frame.endDayAt || "22:00",
    javascript: frame.javascript || "",
  });

  const [sources, setSources] = useState(
    (frame.sources || []).map(({ id, albumId, label, available }) => ({
      id,
      albumId,
      label,
      available,
    }))
  );

  const [openedModal, setOpenedModal] = useState(null);

  const usedAlbumIds = sources.map((source) => Number(source.albumId));
  const availableAlbums = albums.filter(
    (album) => !usedAlbumIds.includes(Number(album.id))
  );

  const handleAddAlbum = (albumId) => {
    const album = albums.find((a) => String(a.id) === String(albumId));
    setOpenedModal(null);
    if (!album) return;
    setSources((prev) => [
      ...prev,
      { albumId: Number(album.id), label: album.title, available: true },
    ]);
    addAlbumRef.current?.focus()
  };

  const openAddAlbum = (event) => {
    event.preventDefault();
    setOpenedModal("addAlbum");
  };

  const handleRemoveSource = (index) => {
    setSources((prev) => prev.filter((_, i) => i !== index));
  };

  const handleInput = ({ target: { name, value, checked, type } }) => {
    setData((prev) => ({
      ...prev,
      [name]: type === "checkbox" ? checked : value,
    }));
  };

  const showStartEndOptions =
    data.rotationUnit !== "day" || parseInt(data.rotationsPerUnit) !== 1;
  const startEndIsInvalid =
    data.endDayAt !== "00:00" && data.endDayAt <= data.startDayAt;

  // Rotation options
  const rotationsOptions = rotationsOptionsForUnit[data.rotationUnit];

  const handleJavascriptSubmitted = (javascript) => {
    setData((prev) => ({ ...prev, javascript }));
    setOpenedModal(null);
  };

  // Update rotations options when unit changes
  useEffect(() => {
    const rotationsPerUnit = getClosestOption(
      rotationsOptions,
      parseInt(data.rotationsPerUnit)
    );
    setData((prev) => ({ ...prev, rotationsPerUnit }));
  }, [data.rotationUnit]);

  useEffect(() => {
    if (!showStartEndOptions) {
      setData((prev) => ({ ...prev, startDayAt: "07:00", endDayAt: "22:00" }));
    }
  }, [showStartEndOptions]);

  useEffect(() => {
    if (!startDayAtRef.current) return;

    startDayAtRef.current.setCustomValidity(
      startEndIsInvalid ? "Start time must be before end time" : ""
    );
  }, [startEndIsInvalid]);

  return html`
    <div className=${styles.frameFields}>
      <div>
        <input type="hidden" name="requesttoken" value="${requestToken}" />

        <div>
          <div className=${styles.sourcesHeader}>
            <h3 className=${styles.fieldTitle}>Albums</h3>
            <button
              type="button"
              className=${styles.addSource}
              title="Add album"
              onClick=${openAddAlbum}
              ref=${addAlbumRef}
            >
              Add
            </button>
          </div>
          ${sources.length === 0 &&
          html`
            <p className=${styles.noSources}>
              <button
                type="button"
                className=${styles.linkButton}
                onClick=${openAddAlbum}
              >
                Select an album
              </button>
              <input
                className=${styles.validityInput}
                tabIndex="-1"
                aria-hidden="true"
                required
              />
            </p>
          `}
          <ul className=${styles.sourceList}>
            ${sources.map(
              ({ id, albumId, label, available }, index) => html`
                <li key=${id ? `s${id}` : `a${albumId}`}>
                  <span className=${styles.sourceLabel} title=${label}>
                    ${label}
                    ${available === false &&
                    html`<span className=${styles.error}>
                      ${" "}(unavailable)</span
                    >`}
                  </span>
                  ${id
                    ? html`<input
                        type="hidden"
                        name=${`sources[${index}][id]`}
                        value=${id}
                      />`
                    : html`<input
                        type="hidden"
                        name=${`sources[${index}][albumId]`}
                        value=${albumId}
                      />`}
                  <button
                    type="button"
                    className=${styles.removeSource}
                    title=${`Remove ${label}`}
                    aria-label=${`Remove ${label}`}
                    onClick=${() => handleRemoveSource(index)}
                  >
                    <svg viewBox="0 0 14 14" aria-hidden="true">
                      <path
                        d="M2 2 L12 12 M12 2 L2 12"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                      />
                    </svg>
                  </button>
                </li>
              `
            )}
          </ul>
        </div>

        ${sources.length >= 2
          ? html`
              <div>
                <h3 className=${styles.fieldTitle}>How to mix albums</h3>
                <div className=${styles.radioButtons}>
                  <${RadioButtons}
                    name="sourceMixing"
                    required
                    onChange=${handleInput}
                    value=${data.sourceMixing}
                    options=${[
                      {
                        value: "pool",
                        label: html`<strong>Mix</strong> all albums together`,
                      },
                      {
                        value: "alternate",
                        label: html`<strong>Take turns</strong> between albums`,
                      },
                      {
                        value: "sequential",
                        label: html`Show <strong>one album at a time</strong>`,
                      },
                    ]}
                  />
                </div>
              </div>
            `
          : html`<input
              type="hidden"
              name="sourceMixing"
              value=${data.sourceMixing}
            />`}

        <div>
          <h3 className=${styles.fieldTitle}>Selection method</h3>
          <div className=${styles.radioButtons}>
            <${RadioButtons}
              name="selectionMethod"
              required
              onChange=${handleInput}
              value=${data.selectionMethod}
              options=${[
                {
                  value: "latest",
                  label: html`Pick the <strong>latest</strong> photo`,
                },
                {
                  value: "oldest",
                  label: html`Pick the <strong> oldest </strong> photo`,
                },
                {
                  value: "random",
                  label: html`Pick a <strong> random </strong> photo`,
                },
              ]}
            />
          </div>

          <p>
            <label>
              <input
                type="checkbox"
                name="favorNewAdditions"
                value="1"
                checked=${data.favorNewAdditions}
                onChange=${handleInput}
              />
              <span>Prioritize photos added within the last 7 days</span>
            </label>
          </p>

          <p className=${styles.tip}>
            Once photos are shown, they're removed from the selection pool.<br />
            When the pool runs dry, all previously shown photos are returned.
          </p>
        </div>

        <div>
          <h3 className=${styles.fieldTitle}>Photo rotation</h3>
          <p>
            Per${" "}
            <select
              name="rotationUnit"
              required
              value="${data.rotationUnit}"
              onChange=${handleInput}
            >
              <option value="day">day</option>
              <option value="hour">hour</option>
              <option value="minute">minute</option>
            </select>
            ${" "} show${" "}
            <select
              name="rotationsPerUnit"
              value="${data.rotationsPerUnit}"
              onChange=${handleInput}
            >
              ${rotationsOptions.map(
                (value) => html`
                  <option key=${value} value=${value}>${value}</option>
                `
              )}
            </select>
            ${" "}${nPhotos(data.rotationsPerUnit, false)}

            <br />

            ${!showStartEndOptions &&
            html`
              <input type="hidden" name="startDayAt" value=${data.startDayAt} />
              <input type="hidden" name="endDayAt" value=${data.endDayAt} />
            `}
            ${showStartEndOptions &&
            html`
              Rotate photos from${" "}
              <input
                type="time"
                name="startDayAt"
                value="${data.startDayAt}"
                required
                ref=${startDayAtRef}
                onChange=${handleInput}
              />
              ${" "}until${" "}
              <input
                type="time"
                name="endDayAt"
                value="${data.endDayAt}"
                required
                onChange=${handleInput}
              />
            `}
          </p>

          ${showStartEndOptions &&
          html` <p className=${styles.tip}>
            Tip: Use the from/until settings to avoid "wasting" photos overnight
            and/or to fine tune each photo's display interval when rotating
            daily.
          </p>`}
          ${startEndIsInvalid
            ? html`
                <p className=${styles.error}>
                  Start time must be before end time
                </p>
              `
            : html`<${Schedule} ...${data} />`}
        </div>
      </div>

      <div className=${styles.previewColumn}>
        <div className=${styles.previewAndDisplayOptions}>
          <div>
            <div className=${styles.preview}>
              <${Screen} className=${styles.screen}>
                <${Frame}
                  showPhotoTimestamp=${data.showPhotoTimestamp}
                  showPhotoPlace=${data.showPhotoPlace}
                  showClock=${data.showClock}
                  photoSize=${data.photoSize}
                  backgroundType=${data.backgroundType}
                  backgroundColor=${data.backgroundColor}
                  image=${testImageLandscape}
                />
              <//>
              <${Screen} className=${styles.screen}>
                <${Frame}
                  showPhotoTimestamp=${data.showPhotoTimestamp}
                  showPhotoPlace=${data.showPhotoPlace}
                  showClock=${data.showClock}
                  photoSize=${data.photoSize}
                  backgroundType=${data.backgroundType}
                  backgroundColor=${data.backgroundColor}
                  image=${testImagePortrait}
                />
              <//>
            </div>
            <p className=${`${styles.tip} text-center`}>
              Previews are accurate to a 1280 x 800 resolution, typical for
              tablets
            </p>
          </div>

          <div>
            <h3 className=${styles.fieldTitle}>Display options</h3>
            <div className=${styles.displayOptionsColumns}>
              <div>
                <label>
                  <input
                    type="checkbox"
                    name="showPhotoTimestamp"
                    value="1"
                    checked=${data.showPhotoTimestamp}
                    onChange=${handleInput}
                  />
                  <span>Show date</span>
                </label>
              </div>

              <div>
                <label>
                  <input
                    type="checkbox"
                    name="showPhotoPlace"
                    value="1"
                    checked=${data.showPhotoPlace}
                    onChange=${handleInput}
                  />
                  <span>Show place</span>
                </label>
              </div>

              <div>
                <label>
                  <input
                    type="checkbox"
                    name="showClock"
                    value="1"
                    checked=${data.showClock}
                    onChange=${handleInput}
                  />
                  <span>Show clock</span>
                </label>
              </div>
            </div>
            ${data.showPhotoPlace &&
            html`
              <div className=${styles.tip}>
                Photo place is sourced from Nextcloud Photos or Memories. If not
                available, nothing will be shown.
              </div>
            `}
            <div className=${styles.radioButtons}>
              <${RadioButtons}
                name="photoSize"
                required
                value=${data.photoSize}
                onChange=${handleInput}
                options=${[
                  {
                    value: "smart-fit",
                    label: html`<strong>Smart fit</strong>: Attempt to fit
                      frame, but keep at least 75% of the photo visible`,
                  },
                  {
                    value: "contain",
                    label: html`<strong>Contain</strong> the full photo within
                      the frame`,
                  },
                  {
                    value: "cover",
                    label: html`<strong>Cover</strong> the full frame, scaling
                      proportionally`,
                  },
                  {
                    value: "stretch",
                    label: html`<strong>Stretch</strong> photo to the edges of
                      the frame`,
                  },
                ]}
              />
            </div>

            ${["smart-fit", "contain"].includes(data.photoSize)
              ? html`
                  <p>
                    Fill uncovered areas with${" "}
                    <span className=${styles.backgroundInputs}>
                      <select
                        name="backgroundType"
                        required
                        value="${data.backgroundType}"
                        onChange=${handleInput}
                      >
                        <option value="aura">aura</option>
                        <option value="color">a background color</option>
                      </select>
                      ${data.backgroundType === "color"
                        ? html`
                            ${`: `}
                            <input
                              name="backgroundColor"
                              value=${data.backgroundColor}
                              className=${styles.colorInput}
                              onChange=${handleInput}
                              type="color"
                            />
                          `
                        : html`
                            <input
                              type="hidden"
                              name="backgroundColor"
                              value=${data.backgroundColor}
                            />
                          `}
                    </span>
                  </p>
                `
              : html`
                  <input
                    type="hidden"
                    name="backgroundType"
                    value=${data.backgroundType}
                  />
                  <input
                    type="hidden"
                    name="backgroundColor"
                    value=${data.backgroundColor}
                  />
                `}
          </div>
        </div>

        <div>
          <h3 className=${styles.fieldTitle}>
            Advanced options (for programmers)
          </h3>

          <input type="hidden" name="javascript" value=${data.javascript} />
          <button
            onClick=${(event) => {
              setOpenedModal("javascript");
              event.preventDefault();
            }}
          >
            Custom JavaScript
          </button>
        </div>
      </div>

      ${openedModal === "addAlbum" &&
      html`<${AddAlbumModal}
        albums=${availableAlbums}
        onCancel=${() => setOpenedModal(null)}
        onSubmit=${handleAddAlbum}
      />`}
      ${openedModal === "javascript" &&
      html`<${JavascriptModal}
        javascript=${data.javascript}
        onCancel=${() => setOpenedModal(null)}
        onSubmit=${handleJavascriptSubmitted}
      />`}
    </div>
  `;
}
