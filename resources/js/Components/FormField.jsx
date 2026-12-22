export default function FormField({ label, error, required = false, children }) {
    return (
        <div>
            <label htmlFor={children.props.id} className="text-sm font-semibold">
                {label}{required ? ' *' : ''}
            </label>
            {children}
            {error && <p className="mt-1 text-sm text-[#8d3a32]">{error}</p>}
        </div>
    );
}
