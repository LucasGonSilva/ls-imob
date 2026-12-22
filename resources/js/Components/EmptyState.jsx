export default function EmptyState({ title, text }) {
    return (
        <div className="rounded-xl border border-dashed border-[#d9d3c7] bg-white px-6 py-10">
            <h2 className="text-lg font-semibold">{title}</h2>
            <p className="mt-2 max-w-xl text-sm leading-relaxed text-[#5c675f]">{text}</p>
        </div>
    );
}
