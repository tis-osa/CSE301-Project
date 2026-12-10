import { STATUS_LABEL } from "../format.js";

function StatusPill({ status }) {
    return <span className={"pill " + status}>{STATUS_LABEL[status] || status}</span>;
}

export default StatusPill;
