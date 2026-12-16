type SkeletonProps = {
  /** card: product tile, article: article card, row: cart/list row, reel: square tile, block: one tall box */
  kind?: "card" | "article" | "row" | "reel" | "block";
  count?: number;
};

/**
 * Shimmer placeholders rendered inside containers that the page scripts fill later.
 * The scripts replace the container's innerHTML, which removes the placeholders.
 */
export default function Skeleton({ kind = "card", count = 4 }: SkeletonProps) {
  return (
    <>
      {Array.from({ length: count }, (_, index) => (
        <div className={`sk sk-${kind}`} aria-hidden="true" key={index}>
          {kind === "card" || kind === "article" ? (
            <>
              <span className="sk-box sk-media" />
              <span className="sk-box sk-line" />
              <span className="sk-box sk-line short" />
              {kind === "card" ? <span className="sk-box sk-button" /> : null}
            </>
          ) : kind === "row" ? (
            <>
              <span className="sk-box sk-thumb" />
              <span className="sk-stack"><span className="sk-box sk-line" /><span className="sk-box sk-line short" /></span>
            </>
          ) : (
            <span className="sk-box sk-media" />
          )}
        </div>
      ))}
    </>
  );
}
