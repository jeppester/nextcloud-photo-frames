import { html } from "../vendor/htm-preact-standalone.min.mjs";
import Breadcrumbs from "../components/Breadcrumbs.mjs";
import FrameFields from "../components/FrameFields.mjs";
import TitleInput from "../components/TitleInput.mjs";

export default function EditPage({ frame, requestToken, albums, urls }) {
  const breadcrumbItems = [
    { title: "Photo frames", url: urls.index },
    {
      title: html`<${TitleInput}
        name="name"
        value=${frame.name || ""}
        placeholder="Enter name"
        autoFocus
      />`,
    },
  ];

  return html`
    <>
    <form action=${urls.create} method="post">
      <${Breadcrumbs} items=${breadcrumbItems}>
        <button type="submit" class="primary">Save frame</button>
      <//>
      <${FrameFields}
        albums=${albums}
        frame=${frame}
        requestToken=${requestToken}
      >
      <//>
    <//>
  `;
}
